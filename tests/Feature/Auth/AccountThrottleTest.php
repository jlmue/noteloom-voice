<?php

it('limits how often a guest may register or ask for a reset link', function (string $route) {
    foreach (range(1, 5) as $attempt) {
        $this->post(route($route))->assertRedirect();
    }

    $this->post(route($route))->assertTooManyRequests();
})->with(['register.store', 'password.email', 'password.update']);
