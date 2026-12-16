<?php
namespace Database\Factories;
use App\Models\EnglishUser;
use Illuminate\Database\Eloquent\Factories\Factory;
class EnglishUserFactory extends Factory
{
    protected $model=EnglishUser::class;
    public function definition():array {
        return ['name'=>'Демо','surname'=>'Профил','last_name'=>'Тестов','email'=>fake()->unique()->safeEmail(),'phone'=>'0000000000','password'=>'DemoPass!2026','role'=>'user','terms_accepted_at'=>now()];
    }
}
