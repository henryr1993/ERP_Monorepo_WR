<?php

namespace App\Core\Services;

/**
 * TOTP (RFC 6238, HMAC-SHA1, 6 digitos, paso de 30 s) compatible con Google Authenticator,
 * Microsoft Authenticator, Authy, 1Password, etc. Sin dependencias externas.
 */
class TotpService
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function __construct(private int $digitos = 6, private int $paso = 30) {}

    public function generarSecreto(int $bytes = 20): string
    {
        return $this->base32Codificar(random_bytes($bytes));
    }

    public function codigo(string $secretoBase32, int $contador): string
    {
        $clave = $this->base32Decodificar($secretoBase32);
        $hash = hash_hmac('sha1', pack('J', $contador), $clave, true);
        $offset = ord($hash[19]) & 0x0F;
        $binario = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($binario % (10 ** $this->digitos)), $this->digitos, '0', STR_PAD_LEFT);
    }

    /**
     * Devuelve el contador (ventana de tiempo) que coincide con el codigo, o null si no es valido.
     * Acepta +-$ventana pasos para tolerar desfase de reloj.
     */
    public function verificar(string $secretoBase32, string $codigo, ?int $ahora = null, int $ventana = 1): ?int
    {
        if (! preg_match('/^\d{'.$this->digitos.'}$/', $codigo)) {
            return null;
        }
        $actual = intdiv($ahora ?? time(), $this->paso);
        for ($i = -$ventana; $i <= $ventana; $i++) {
            if (hash_equals($this->codigo($secretoBase32, $actual + $i), $codigo)) {
                return $actual + $i;
            }
        }

        return null;
    }

    public function uri(string $secretoBase32, string $cuenta, string $emisor): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            rawurlencode($emisor), rawurlencode($cuenta), $secretoBase32, rawurlencode($emisor),
            $this->digitos, $this->paso
        );
    }

    public function base32Codificar(string $datos): string
    {
        $bits = '';
        foreach (str_split($datos) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $salida = '';
        foreach (str_split($bits, 5) as $trozo) {
            $salida .= self::ALFABETO[bindec(str_pad($trozo, 5, '0'))];
        }

        return $salida;
    }

    public function base32Decodificar(string $texto): string
    {
        $bits = '';
        foreach (str_split(strtoupper(rtrim($texto, '='))) as $c) {
            $pos = strpos(self::ALFABETO, $c);
            if ($pos === false) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $salida = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $salida .= chr(bindec($byte));
            }
        }

        return $salida;
    }
}
