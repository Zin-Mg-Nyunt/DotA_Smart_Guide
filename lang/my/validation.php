<?php

// Rules that the current forms can hit. Others fall back to English.
return [
    'confirmed' => ':attribute နှစ်ခု မတူပါ။',
    'current_password' => 'စကားဝှက် မမှန်ပါ။',
    'email' => 'Email ပုံစံ မမှန်ပါ။',
    'in' => 'ရွေးထားတဲ့ :attribute မမှန်ပါ။',
    'max' => [
        'string' => ':attribute က စာလုံး :max လုံးထက် မပိုရပါ။',
    ],
    'min' => [
        'string' => ':attribute က အနည်းဆုံး :min လုံး ရှိရပါမယ်။',
    ],
    'required' => ':attribute ဖြည့်ပေးပါ။',
    'unique' => ':attribute ကို သုံးထားပြီးသားပါ။',

    'attributes' => [
        'name' => 'နာမည်',
        'email' => 'Email',
        'password' => 'စကားဝှက်',
        'current_password' => 'လက်ရှိ စကားဝှက်',
    ],
];
