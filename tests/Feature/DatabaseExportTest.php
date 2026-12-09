<?php

it('shows the Database Export utility to super users', function () {
    $this->actingAs(superUser())
        ->get(cp_route('utilities.database-export'))
        ->assertOk()
        ->assertSee('Download .sql file');
});

it('keeps the export from guests', function () {
    $this->post(cp_route('utilities.database-export.download'))
        ->assertRedirect();
});

it('refuses to export a non-MySQL database', function () {
    // Testbench runs on SQLite.
    $this->actingAs(superUser())
        ->post(cp_route('utilities.database-export.download'))
        ->assertStatus(400);
});
