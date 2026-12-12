<?php

namespace App\Http\Requests;

class SellerRegisterRequest extends RegisterRequest
{
    public function rules(): array
    {
        return parent::rules() + (new RestaurantRequest)->rules();
    }

    public function messages(): array
    {
        return parent::messages() + (new RestaurantRequest)->messages();
    }

    public function attributes(): array
    {
        return ['restaurant_name' => 'nama restoran'];
    }
}
