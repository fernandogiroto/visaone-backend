<?php

namespace Tests\Feature;

use Tests\TestCase;

class VisaCatalogTest extends TestCase
{
    public function test_every_visa_is_complete_and_sourced(): void
    {
        foreach (config('visas.visas') as $key => $visa) {
            foreach (['label', 'audience', 'arrival', 'work', 'income', 'fee', 'decision'] as $field) {
                $this->assertArrayHasKey($field, $visa, "$key sem $field");
            }
            $this->assertContains($visa['layout'], ['residence', 'study', 'work', 'remote', 'income', 'business', 'family'], $key);
            $this->assertContains($visa['status'], ['open', 'quota', 'suspended'], $key);
            $this->assertContains($visa['confidence'], ['official', 'partial'], $key);
            $this->assertContains($visa['ease'], [1, 2, 3, 4, 5], $key);
            $this->assertArrayHasKey($visa['destination'], config('visas.destinations'), $key);
            $this->assertNotEmpty($visa['sources'], $key);
            $this->assertNotEmpty($visa['origins'], $key);
            $this->assertArrayNotHasKey($visa['destination'], $visa['origins'], "$key aceita o próprio país");
            $this->assertEmpty(array_diff_key($visa['origins'], config('visas.origins')), $key);
            $this->assertEmpty(array_diff_key($visa['steps'], config('visas.steps')), $key);
        }
    }

    public function test_route_lists_easiest_first_and_suspended_last(): void
    {
        $visas = collect($this->getJson('/api/visas?origin=BR&destination=PT')->assertOk()->json('visas'));

        $this->assertSame(['PT'], $visas->pluck('destination')->unique()->values()->all());
        $this->assertSame('pt_study', $visas->first()['key']);
        $this->assertSame('pt_job_seeker', $visas->last()['key']);
    }

    public function test_requirements_change_with_the_origin(): void
    {
        $get = fn (string $origin) => collect($this->getJson("/api/visas?origin=$origin")->assertOk()->json('visas'))->keyBy('key');
        [$br, $co] = [$get('BR'), $get('CO')];

        // trabalho para descendentes de italianos: o decreto inclui o Brasil, mas não a Colômbia
        $this->assertTrue($br->has('it_descent_work'));
        $this->assertFalse($co->has('it_descent_work'));

        $this->assertContains('CPF', $br['ie_english']['steps'][0]['documents']);
        $this->assertNotContains('CPF', $co['ie_english']['steps'][0]['documents']);
        $this->assertGreaterThan($br['ie_english']['ease'], $co['ie_english']['ease']);
    }

    public function test_every_route_between_different_countries_has_a_visa(): void
    {
        foreach (array_keys(config('visas.origins')) as $origin) {
            foreach (array_keys(config('visas.destinations')) as $destination) {
                $visas = $this->getJson("/api/visas?origin=$origin&destination=$destination")->assertOk()->json('visas');
                $this->assertSame($origin === $destination, $visas === [], "$origin para $destination");
            }
        }
    }

    public function test_the_rule_follows_the_nationality(): void
    {
        $keys = fn (string $origin, string $destination) => array_column($this->getJson("/api/visas?origin=$origin&destination=$destination")->json('visas'), 'key');

        // europeu na Europa: só o registro, nunca os vistos de quem vem de fora
        $this->assertSame(['es_eu_citizen'], $keys('IT', 'ES'));
        $this->assertNotContains('es_eu_citizen', $keys('BR', 'ES'));

        // acordo do Mercosul: só sul-americanos, e o da Colômbia não vale para a Venezuela
        $this->assertSame('ar_mercosur', $keys('BR', 'AR')[0]);
        $this->assertNotContains('ar_mercosur', $keys('ES', 'AR'));
        $this->assertContains('co_mercosur', $keys('AR', 'CO'));
        $this->assertNotContains('co_mercosur', $keys('VE', 'CO'));

        // Brasil: portugueses pela CPLP e venezuelanos por regra própria
        $this->assertContains('br_cplp', $keys('PT', 'BR'));
        $this->assertNotContains('br_cplp', $keys('ES', 'BR'));
        $this->assertContains('br_venezuelan', $keys('VE', 'BR'));

        // Estados Unidos: TN só para mexicanos, E-2 só com tratado, e venezuelanos sem estudo nem família
        $this->assertContains('us_tn', $keys('MX', 'US'));
        $this->assertNotContains('us_tn', $keys('BR', 'US'));
        $this->assertContains('us_investor', $keys('PT', 'US'));
        $this->assertNotContains('us_investor', $keys('BR', 'US'));
        $this->assertEmpty(array_intersect(['us_study', 'us_family'], $keys('VE', 'US')));

        // mexicanos e americanos não entram nos acordos do Mercosul; descendentes de italianos: só americanos
        $this->assertNotContains('br_mercosur', $keys('MX', 'BR'));
        $this->assertNotContains('ar_mercosur', $keys('US', 'AR'));
        $this->assertContains('it_descent_work', $keys('US', 'IT'));
        $this->assertNotContains('it_descent_work', $keys('MX', 'IT'));
    }

    public function test_brief_list_has_only_what_the_form_uses(): void
    {
        $visas = $this->getJson('/api/visas?brief=1')->assertOk()->json('visas');

        $this->assertCount(count($this->getJson('/api/visas')->json('visas')), $visas);
        $this->assertEqualsCanonicalizing(['key', 'label', 'origin', 'destination', 'status'], array_keys($visas[0]));
    }

    public function test_unknown_country_is_rejected(): void
    {
        $this->getJson('/api/visas?origin=XX')->assertStatus(422);
    }
}
