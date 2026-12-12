<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validacao de dados no servidor.
 * Uso: Validator::make($dados, ['nome' => 'required|max:120', 'email' => 'required|email'])
 */
class Validator
{
    public static function make(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $rulesList = explode('|', $ruleString);
            $label = ucfirst(str_replace('_', ' ', $field));
            $isNullable = in_array('nullable', $rulesList, true);

            if ($isNullable && ($value === null || $value === '')) {
                continue;
            }

            foreach ($rulesList as $rule) {
                if ($rule === 'nullable' || $rule === '') {
                    continue;
                }
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $stringValue = is_string($value) ? trim($value) : $value;

                switch ($name) {
                    case 'required':
                        if ($stringValue === null || $stringValue === '' || (is_array($stringValue) && count($stringValue) === 0)) {
                            $errors[$field] = $label . ' e obrigatorio.';
                        }
                        break;
                    case 'email':
                        if ($stringValue !== null && $stringValue !== '' && !filter_var((string) $stringValue, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = $label . ' possui e-mail invalido.';
                        }
                        break;
                    case 'min':
                        if ($stringValue !== null && $stringValue !== '' && mb_strlen((string) $stringValue) < (int) $param) {
                            $errors[$field] = $label . ' deve ter no minimo ' . $param . ' caracteres.';
                        }
                        break;
                    case 'max':
                        if ($stringValue !== null && $stringValue !== '' && mb_strlen((string) $stringValue) > (int) $param) {
                            $errors[$field] = $label . ' deve ter no maximo ' . $param . ' caracteres.';
                        }
                        break;
                    case 'numeric':
                        if ($stringValue !== null && $stringValue !== '' && !is_numeric(str_replace(',', '.', (string) $stringValue))) {
                            $errors[$field] = $label . ' deve ser numerico.';
                        }
                        break;
                    case 'date':
                        if ($stringValue !== null && $stringValue !== '' && strtotime((string) $stringValue) === false) {
                            $errors[$field] = $label . ' possui data invalida.';
                        }
                        break;
                    case 'cpf':
                        if ($stringValue !== null && $stringValue !== '' && !self::validCpf((string) $stringValue)) {
                            $errors[$field] = $label . ' possui CPF invalido.';
                        }
                        break;
                    case 'in':
                        $allowed = $param !== null ? explode(',', $param) : [];
                        if ($stringValue !== null && $stringValue !== '' && !in_array((string) $stringValue, $allowed, true)) {
                            $errors[$field] = $label . ' possui valor invalido.';
                        }
                        break;
                }
            }
        }

        return $errors;
    }

    public static function validCpf(string $cpf): bool
    {
        $cpf = preg_replace('/\D/', '', $cpf) ?? '';
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $sum = 0;
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $digit = ((10 * $sum) % 11) % 10;
            if ((int) $cpf[$t] !== $digit) {
                return false;
            }
        }
        return true;
    }

    public static function validCnpj(string $cnpj): bool
    {
        $cnpj = preg_replace('/\D/', '', $cnpj) ?? '';
        if (strlen($cnpj) !== 14) {
            return false;
        }
        if (preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }
        for ($t = 13; $t < 15; $t++) {
            $sum = 0;
            $weights = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];
            for ($i = 0; $i < $t; $i++) {
                $sum += (int) $cnpj[$i] * $weights[$i];
            }
            $digit = ($sum % 11) % 10;
            if ((int) $cnpj[$t] !== $digit) {
                return false;
            }
        }
        return true;
    }

    public static function validTelefone(string $telefone): bool
    {
        $digits = preg_replace('/\D/', '', $telefone) ?? '';
        return strlen($digits) >= 10 && strlen($digits) <= 15;
    }

    public static function validHorario(string $horario): bool
    {
        return (bool) preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $horario);
    }
}
