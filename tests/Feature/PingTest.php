<?php

test('the api ping endpoint is publicly reachable and healthy', function () {
    $this->getJson('/api/v1/ping')
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'service' => 'bim-backend',
        ])
        ->assertJsonStructure(['status', 'service', 'time']);
});
