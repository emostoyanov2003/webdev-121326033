<?php
namespace Tests\Feature;
use Tests\TestCase;
class ExampleTest extends TestCase
{
    public function test_home_redirects_to_the_english_login():void
    {
        $this->get('/')->assertRedirect(route('english.login'));
        $this->get(route('english.login'))->assertOk()->assertSee('Вход');
    }
}
