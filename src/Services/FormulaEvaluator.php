<?php

namespace Platform\Tables\Services;

/**
 * Sicherer Arithmetik-Evaluator für Formel-Spalten (KEIN eval).
 * Unterstützt: Zahlen, + - * /, Klammern, unäres Minus, round(x[,n]),
 * und Spaltenbezüge als {Spaltenname} (werden über $refs als Zahl aufgelöst).
 * Bezüge über Spalten DERSELBEN Zeile — keine zeilenübergreifenden Verweise.
 */
class FormulaEvaluator
{
    /** @var array<string,float> name(lowercase) => Wert */
    private array $refs = [];

    private string $s = '';

    private int $i = 0;

    private bool $error = false;

    /**
     * @param  array<string,float|int|null>  $refs  Spaltenname => numerischer Wert
     */
    public function evaluate(string $expr, array $refs): ?float
    {
        $this->refs = [];
        foreach ($refs as $k => $v) {
            if ($v !== null && is_numeric($v)) {
                $this->refs[mb_strtolower(trim((string) $k))] = (float) $v;
            }
        }
        $this->s = $expr;
        $this->i = 0;
        $this->error = false;

        if (trim($expr) === '') {
            return null;
        }

        $val = $this->parseExpr();
        $this->skipWs();
        if ($this->error || $this->i < mb_strlen($this->s) || ! is_finite((float) $val)) {
            return null;
        }

        return $val;
    }

    private function parseExpr(): float
    {
        $v = $this->parseTerm();
        while (! $this->error) {
            $op = $this->peekOp(['+', '-']);
            if ($op === null) {
                break;
            }
            $this->i++;
            $rhs = $this->parseTerm();
            $v = $op === '+' ? $v + $rhs : $v - $rhs;
        }

        return $v;
    }

    private function parseTerm(): float
    {
        $v = $this->parseFactor();
        while (! $this->error) {
            $op = $this->peekOp(['*', '/']);
            if ($op === null) {
                break;
            }
            $this->i++;
            $rhs = $this->parseFactor();
            if ($op === '*') {
                $v *= $rhs;
            } else {
                if ($rhs == 0.0) {
                    $this->error = true;

                    return 0.0;
                }
                $v /= $rhs;
            }
        }

        return $v;
    }

    private function parseFactor(): float
    {
        $this->skipWs();
        if ($this->i >= mb_strlen($this->s)) {
            $this->error = true;

            return 0.0;
        }
        $c = $this->s[$this->i];

        if ($c === '+') {
            $this->i++;

            return $this->parseFactor();
        }
        if ($c === '-') {
            $this->i++;

            return -$this->parseFactor();
        }
        if ($c === '(') {
            $this->i++;
            $v = $this->parseExpr();
            $this->expect(')');

            return $v;
        }
        if ($c === '{') {
            return $this->parseRef();
        }
        if (ctype_alpha($c)) {
            return $this->parseFunc();
        }

        return $this->parseNumber();
    }

    private function parseRef(): float
    {
        $end = mb_strpos($this->s, '}', $this->i);
        if ($end === false) {
            $this->error = true;

            return 0.0;
        }
        $name = mb_strtolower(trim(mb_substr($this->s, $this->i + 1, $end - $this->i - 1)));
        $this->i = $end + 1;
        if (! array_key_exists($name, $this->refs)) {
            // Unbekannte oder nicht-numerische Spalte -> als 0 behandeln
            return 0.0;
        }

        return $this->refs[$name];
    }

    private function parseFunc(): float
    {
        $start = $this->i;
        while ($this->i < mb_strlen($this->s) && ctype_alpha($this->s[$this->i])) {
            $this->i++;
        }
        $fn = mb_strtolower(mb_substr($this->s, $start, $this->i - $start));
        $this->skipWs();
        $this->expect('(');
        $args = [$this->parseExpr()];
        $this->skipWs();
        while (! $this->error && $this->i < mb_strlen($this->s) && $this->s[$this->i] === ',') {
            $this->i++;
            $args[] = $this->parseExpr();
            $this->skipWs();
        }
        $this->expect(')');

        return match ($fn) {
            'round' => round($args[0], (int) ($args[1] ?? 0)),
            'abs' => abs($args[0]),
            'min' => min($args),
            'max' => max($args),
            default => $this->fail(),
        };
    }

    private function parseNumber(): float
    {
        $start = $this->i;
        while ($this->i < mb_strlen($this->s) && (ctype_digit($this->s[$this->i]) || $this->s[$this->i] === '.')) {
            $this->i++;
        }
        $num = mb_substr($this->s, $start, $this->i - $start);
        if ($num === '' || ! is_numeric($num)) {
            $this->error = true;

            return 0.0;
        }

        return (float) $num;
    }

    private function peekOp(array $ops): ?string
    {
        $this->skipWs();
        if ($this->i < mb_strlen($this->s) && in_array($this->s[$this->i], $ops, true)) {
            return $this->s[$this->i];
        }

        return null;
    }

    private function expect(string $ch): void
    {
        $this->skipWs();
        if ($this->i < mb_strlen($this->s) && $this->s[$this->i] === $ch) {
            $this->i++;

            return;
        }
        $this->error = true;
    }

    private function skipWs(): void
    {
        while ($this->i < mb_strlen($this->s) && ctype_space($this->s[$this->i])) {
            $this->i++;
        }
    }

    private function fail(): float
    {
        $this->error = true;

        return 0.0;
    }
}
