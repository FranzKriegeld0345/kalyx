<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Commands;
use Kalyx\Console\Output;
use Kalyx\Core\Container\Container;
use Kalyx\Core\Http\HttpKernel;
use Kalyx\Core\Http\Routing\Router;
use Kalyx\Core\Support\Source;

/**
 * The application as a graph: what handles which route, what runs in between, what each
 * class asks for, and where every link is made. Read only: nothing is built except the
 * route table and the kernel.
 *
 * Edge types:
 *  - handles: route → handler action, command → command class
 *  - uses:    route → middleware (global first, then the route's own)
 *  - injects: class → constructor dependency
 *  - binds:   interface or id → the class the container builds for it
 */
#[Command('graph', 'The connections between routes, handlers, middleware, commands and services')]
final class GraphCommand
{
    /** @var array<string, array{id: string, type: string, label: string, source: array{file: string, line: int}|null}> */
    private array $nodes = [];

    /** @var array<string, array{from: string, to: string, type: string, source: array{file: string, line: int}|null}> */
    private array $edges = [];

    /** @var array<string, true> */
    private array $expanded = [];

    public function __construct(
        private readonly Router $router,
        private readonly Container $container,
        private readonly Commands $commands,
    ) {
    }

    public function __invoke(Output $output, #[Option('Print JSON for tools')] bool $json = false): void
    {
        $this->nodes = $this->edges = $this->expanded = [];
        $this->build();

        if ($json) {
            $output->json([
                'schema' => AboutCommand::SCHEMA,
                'nodes' => array_values($this->nodes),
                'edges' => array_values($this->edges),
            ]);

            return;
        }

        $rows = [];

        foreach ($this->edges as $edge) {
            $rows[] = [$this->nodes[$edge['from']]['label'], $edge['type'], $this->nodes[$edge['to']]['label']];
        }

        $output->table(['From', 'Edge', 'To'], $rows);
        $output->line(sprintf('%d nodes, %d edges. Use --json to get the file and line of each.', count($this->nodes), count($this->edges)));
    }

    private function build(): void
    {
        $global = [];

        foreach ($this->container->make(HttpKernel::class)->middleware() as $middleware) {
            $global[] = is_string($middleware) ? $middleware : $middleware::class;
        }

        foreach ($this->router->routes() as $route) {
            $routeId = $this->node('route', implode('|', $route->methods) . ' ' . $route->path, $route->source);
            $action = method_exists($route->handler, $route->action)
                ? Source::ofMethod(new \ReflectionMethod($route->handler, $route->action))
                : null;
            $actionId = $this->node('action', $route->handler . '::' . $route->action, $action);

            $this->edge($routeId, $actionId, 'handles', $route->source);
            $this->expand($route->handler, $actionId);

            foreach ([...$global, ...$route->middleware] as $middleware) {
                $this->edge($routeId, $this->classNode($middleware), 'uses', $route->source);
                $this->expand($middleware);
            }
        }

        foreach ($this->commands->all() as $command) {
            $id = $this->node('command', $command->name, $command->source);
            $this->edge($id, $this->classNode($command->class), 'handles', $command->source);
            $this->expand($command->class);
        }

        // Bindings, but only for ids something in the graph asks for.
        foreach ($this->container->definitions() as $id => $definition) {
            $from = 'class:' . $id;

            if (is_string($definition->concrete) && $definition->concrete !== $id && isset($this->nodes[$from])) {
                $this->edge($from, $this->classNode($definition->concrete), 'binds', $definition->source);
                $this->expand($definition->concrete);
            }
        }
    }

    /**
     * Add "injects" edges for a class's constructor, then for each dependency in turn.
     */
    private function expand(string $class, ?string $from = null): void
    {
        $from ??= $this->classNode($class);

        if (isset($this->expanded[$from]) || !class_exists($class)) {
            return;
        }

        $this->expanded[$from] = true;
        $constructor = new \ReflectionClass($class)->getConstructor();

        if ($constructor === null) {
            return;
        }

        $source = Source::ofMethod($constructor);

        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();

            // Scalars and closures are values handed in by a factory, not services.
            if (!$type instanceof \ReflectionNamedType || $type->isBuiltin() || $type->getName() === \Closure::class) {
                continue;
            }

            $this->edge($from, $this->classNode($type->getName()), 'injects', $source);
            $this->expand($type->getName());
        }
    }

    private function classNode(string $class): string
    {
        $source = null;

        if (class_exists($class) || interface_exists($class)) {
            $reflection = new \ReflectionClass($class);
            $file = $reflection->getFileName();
            $line = $reflection->getStartLine();
            $source = $file !== false && $line !== false ? new Source($file, $line) : null;
        }

        return $this->node('class', $class, $source);
    }

    private function node(string $type, string $label, ?Source $source): string
    {
        $id = $type . ':' . $label;
        $this->nodes[$id] ??= ['id' => $id, 'type' => $type, 'label' => $label, 'source' => $source?->toArray()];

        return $id;
    }

    private function edge(string $from, string $to, string $type, ?Source $source): void
    {
        $this->edges[$from . ' ' . $type . ' ' . $to] ??= ['from' => $from, 'to' => $to, 'type' => $type, 'source' => $source?->toArray()];
    }
}
