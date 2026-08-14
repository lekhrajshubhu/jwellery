<?php

it('returns the example api response', function (): void {
    $this->getJson('/api/v1/example')
        ->assertOk()
        ->assertExactJson([
            'success' => true,
            'message' => 'Jwellery package API is working.',
        ]);
});
