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
            $this->assertContains($visa['layout'], ['study', 'work', 'remote', 'income', 'business', 'family'], $key);
            $this->assertContains($visa['status'], ['open', 'quota', 'suspended'], $key);
            $this->assertContains($visa['confidence'], ['official', 'partial'], $key);
            $this->assertContains($visa['ease'], [1, 2, 3, 4, 5], $key);
            $this->assertArrayHasKey($visa['destination'], config('visas.destinations'), $key);
            $this->assertNotEmpty($visa['sources'], $key);
            $this->assertNotEmpty($visa['origins'], $key);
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

    public function test_unknown_country_is_rejected(): void
    {
        $this->getJson('/api/visas?origin=XX')->assertStatus(422);
    }
}
