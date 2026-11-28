
<?php

class CustomerModule
{
    public function validate($input)
    {
        $data = [
            'customer_name' => trim($input['customer_name'] ?? ''),
            'company_name'  => trim($input['company_name'] ?? ''),
            'gst_number'    => trim($input['gst_number'] ?? ''),
            'mobile_number' => trim($input['mobile_number'] ?? ''),
            'address'       => trim($input['address'] ?? ''),
            'city'          => trim($input['city'] ?? ''),
            'email_id'      => trim($input['email_id'] ?? '')
        ];

        $errors = [];

        if ($data['customer_name'] === '') {
            $errors['customer_name'] = 'Customer name is required.';
        }

        if ($data['mobile_number'] === '') {
            $errors['mobile_number'] = 'Mobile number is required.';
        } elseif (!preg_match('/^[0-9+\s()-]{7,20}$/',
            $data['mobile_number'])) {
            $errors['mobile_number'] = 'Enter a valid mobile number.';
        }

        if ($data['address'] === '') {
            $errors['address'] = 'Address is required.';
        }

        if ($data['city'] === '') {
            $errors['city'] = 'City is required.';
        }

        if (
            $data['email_id'] !== '' &&
            !filter_var($data['email_id'], FILTER_VALIDATE_EMAIL)
        ) {
            $errors['email_id'] = 'Enter a valid email address.';
        }

        return [
            'data' => $data,
            'errors' => $errors
        ];
    }
}
