<?php
return [
    'defaults'=>['guard'=>'english','passwords'=>'english'],
    'guards'=>['english'=>['driver'=>'session','provider'=>'english_users']],
    'providers'=>['english_users'=>['driver'=>'eloquent','model'=>\App\Models\EnglishUser::class]],
    'passwords'=>['english'=>['provider'=>'english_users','table'=>'english_password_reset_tokens','expire'=>60,'throttle'=>60]],
    'password_timeout'=>10800,
];
