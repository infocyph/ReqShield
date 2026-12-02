<?php

declare(strict_types=1);

namespace Infocyph\ReqShield\Benchmarks;

use Closure;
use ReflectionMethod;
use Infocyph\ReqShield\Enums\BuiltinRule;
use Infocyph\ReqShield\Support\SchemaCompiler;
use PhpBench\Attributes as Bench;

/**
 * PhpBench discovers this entry point from the benchmark directory.
 *
 * @api
 */
#[Bench\Revs(2000)]
#[Bench\Iterations(5)]
#[Bench\Warmup(1)]
final class ResolverBench
{
    private SchemaCompiler $compiler;

    /** @var Closure(string): string */
    private Closure $resolveRuleClass;

    public function __construct()
    {
        SchemaCompiler::clearResolvedBuiltinRuleClassCache();
        $this->compiler = new SchemaCompiler();
        $this->compiler->compile([
            'email' => 'required|email|max:255',
        ]);

        $method = new ReflectionMethod(SchemaCompiler::class, 'resolveRuleClass');
        $resolve = $method->getClosure($this->compiler);
        $this->resolveRuleClass = static function (string $ruleName) use ($resolve): string {
            $class = $resolve($ruleName);
            if (!is_string($class)) {
                throw new \UnexpectedValueException('Rule resolver returned a non-string class name.');
            }

            return $class;
        };
    }

    #[Bench\Groups(['resolver', 'resolver-enum-resolve'])]
    public function benchBuiltinRuleResolve(): void
    {
        BuiltinRule::resolve('email');
    }

    #[Bench\Groups(['resolver', 'resolver-compiler-cached'])]
    public function benchCompilerCachedResolveRuleClass(): void
    {
        ($this->resolveRuleClass)('email');
    }

    #[Bench\Groups(['resolver', 'resolver-token-map-lookup'])]
    public function benchTokenToClassMapLookup(): void
    {
        BuiltinRule::tokenToClassMap()['email'];
    }
}
