<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

final class ConditionalCompiler extends AbstractCompiler
{
    protected function syntaxPattern(): string
    {
        return '/@(?:if|elseif|else|endif)\b/';
    }

    public function compile(string $source): string
    {
        $expression = <<<'REGEX'
        /
        @(?<directive>if|elseif)
        \s*
        \(
            (?<condition>
                (?:
                    [^()]++
                    |
                    \( (?:(?&condition))? \)
                )*
            )
        \)
        /x
        REGEX;

        $source = preg_replace_callback(
            $expression,
            static function (array $matches): string {
                $directive = $matches['directive'];
                $condition = $matches['condition'];

                return $directive === 'if'
                    ? "<?php if ({$condition}): ?>"
                    : "<?php elseif ({$condition}): ?>";
            },
            $source
        );

        if ($source === null) {
            throw new \RuntimeException(
                'Error al compilar condiciones: ' . preg_last_error_msg()
            );
        }

        return $this->replace($source, [
            '/@else\b/' => '<?php else: ?>',
            '/@endif\b/' => '<?php endif; ?>',
        ]);
    }
}
