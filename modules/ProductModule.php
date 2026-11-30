<?php

class ProductModule
{
    public function validate($input)
    {
        $data = [
            'product_name' => trim($input['product_name'] ?? ''),
            'price' => trim($input['price'] ?? ''),
            'front_back_price' => trim($input['front_back_price'] ?? '')
        ];

        $errors = [];

        if ($data['product_name'] === '') {
            $errors['product_name'] =
                'Product name is required.';
        }

        if ($data['price'] === '') {
            $errors['price'] =
                'Product price is required.';
        } elseif (
            !is_numeric($data['price']) ||
            (float) $data['price'] < 0 ||
            !is_finite((float) $data['price']) ||
            (float) $data['price'] > 99999999.99
        ) {
            $errors['price'] =
                'Enter a valid product price.';
        } else {
            $data['price'] = number_format(
                (float) $data['price'],
                2,
                '.',
                ''
            );
        }

        if ($data['front_back_price'] === '') {
            $errors['front_back_price'] =
                'Front & Back product price is required.';
        } elseif (
            !is_numeric($data['front_back_price']) ||
            (float) $data['front_back_price'] < 0 ||
            !is_finite((float) $data['front_back_price']) ||
            (float) $data['front_back_price'] > 99999999.99
        ) {
            $errors['front_back_price'] =
                'Enter a valid Front & Back price.';
        } else {
            $data['front_back_price'] = number_format(
                (float) $data['front_back_price'],
                2,
                '.',
                ''
            );
        }

        return [
            'data' => $data,
            'errors' => $errors
        ];
    }

    public function validatePricing($input)
    {
        $price = trim($input['half_cutting'] ?? '');

        if (
            $price === '' ||
            !is_numeric($price) ||
            !is_finite((float) $price) ||
            (float) $price < 0 ||
            (float) $price > 99999999.99
        ) {
            return [
                'price' => null,
                'error' => 'Enter a valid half cutting price.'
            ];
        }

        return [
            'price' => number_format((float) $price, 2, '.', ''),
            'error' => null
        ];
    }

    // Validate all pricing settings
    public function validatePricingSettings($input)
    {
        $keys = [
            'half_cutting',
            'lamination_glossy',
            'lamination_glossy_front_back',
            'lamination_matte',
            'lamination_matte_front_back',
            'lamination_velvet',
            'lamination_velvet_front_back',
            'creasing_option_1',
            'creasing_option_2'
        ];

        $prices = [];
        $errors = [];

        foreach ($keys as $key) {

            $value = trim((string) ($input[$key] ?? ''));

            if (
                $value === '' ||
                !is_numeric($value) ||
                !is_finite((float) $value) ||
                (float) $value < 0 ||
                (float) $value > 99999999.99
            ) {
                $errors[$key] = 'Enter a valid price.';
                continue;
            }

            $prices[$key] = number_format(
                (float) $value,
                2,
                '.',
                ''
            );
        }

        return [
            'prices' => $prices,
            'errors' => $errors
        ];
    }

}
