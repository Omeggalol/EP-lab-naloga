<?php

// Ista pravila veljajo za stranko, prodajalca in administratorja.
class PersonalData {

    public static function checkValues(array $values) {
        $errors = [];
        $namePattern = "/\A\p{L}[\p{L}\p{M} .’'-]{0,79}\z/u";
        if (!preg_match($namePattern, $values['first_name'])) {
            $errors['first_name'] = 'Vpiši ime brez številk, dolgo največ 80 znakov.';
        }
        if (!preg_match($namePattern, $values['last_name'])) {
            $errors['last_name'] = 'Vpiši priimek brez številk, dolg največ 80 znakov.';
        }
        if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Vpiši veljaven e-poštni naslov.';
        }
        return $errors;
    }
}
