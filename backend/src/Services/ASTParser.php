<?php

declare(strict_types=1);

namespace CodeExplorer\Services;

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use PhpParser\Node\Stmt;
use PhpParser\Node\Expr;

class ASTParser
{
    private \PhpParser\Parser $parser;

    public function __construct()
    {
        $this->parser = (new ParserFactory())->createForNewestSupportedVersion();
    }

    public function parseFile(string $code): ?array
    {
        try {
            $ast = $this->parser->parse($code);
            if ($ast === null) {
                return null;
            }
            return $this->extractStructure($ast);
        } catch (Error $e) {
            return [
                'error' => $e->getMessage(),
                'line' => $e->getStartLine(),
            ];
        }
    }

    private function extractStructure(array $ast): array
    {
        $structure = [
            'namespace' => null,
            'uses' => [],
            'classes' => [],
            'traits' => [],
            'interfaces' => [],
            'functions' => [],
        ];

        foreach ($ast as $node) {
            if ($node instanceof Stmt\Namespace_) {
                $structure['namespace'] = $node->name ? $node->name->toString() : null;
                
                foreach ($node->stmts as $stmt) {
                    $this->processStatement($stmt, $structure);
                }
            } else {
                $this->processStatement($node, $structure);
            }
        }

        return $structure;
    }

    private function processStatement(Node $stmt, array &$structure): void
    {
        if ($stmt instanceof Stmt\Use_) {
            foreach ($stmt->uses as $use) {
                $structure['uses'][] = [
                    'name' => $use->name->toString(),
                    'alias' => $use->alias ? $use->alias->toString() : null,
                ];
            }
        } elseif ($stmt instanceof Stmt\Class_) {
            $structure['classes'][] = $this->extractClass($stmt);
        } elseif ($stmt instanceof Stmt\Trait_) {
            $structure['traits'][] = $this->extractTrait($stmt);
        } elseif ($stmt instanceof Stmt\Interface_) {
            $structure['interfaces'][] = $this->extractInterface($stmt);
        } elseif ($stmt instanceof Stmt\Function_) {
            $structure['functions'][] = $this->extractFunction($stmt);
        }
    }

    private function extractClass(Stmt\Class_ $class): array
    {
        $data = [
            'name' => $class->name ? $class->name->toString() : 'anonymous',
            'extends' => $class->extends ? $class->extends->toString() : null,
            'implements' => [],
            'traits' => [],
            'properties' => [],
            'methods' => [],
            'constants' => [],
            'isAbstract' => $class->isAbstract(),
            'isFinal' => $class->isFinal(),
            'startLine' => $class->getStartLine(),
            'endLine' => $class->getEndLine(),
        ];

        foreach ($class->implements as $interface) {
            $data['implements'][] = $interface->toString();
        }

        foreach ($class->stmts as $stmt) {
            if ($stmt instanceof Stmt\TraitUse) {
                foreach ($stmt->traits as $trait) {
                    $data['traits'][] = $trait->toString();
                }
            } elseif ($stmt instanceof Stmt\Property) {
                $data['properties'][] = $this->extractProperty($stmt);
            } elseif ($stmt instanceof Stmt\ClassMethod) {
                $data['methods'][] = $this->extractMethod($stmt);
            } elseif ($stmt instanceof Stmt\ClassConst) {
                foreach ($stmt->consts as $const) {
                    $data['constants'][] = [
                        'name' => $const->name->toString(),
                        'visibility' => $this->getVisibility($stmt),
                    ];
                }
            }
        }

        return $data;
    }

    private function extractTrait(Stmt\Trait_ $trait): array
    {
        $data = [
            'name' => $trait->name->toString(),
            'properties' => [],
            'methods' => [],
            'startLine' => $trait->getStartLine(),
            'endLine' => $trait->getEndLine(),
        ];

        foreach ($trait->stmts as $stmt) {
            if ($stmt instanceof Stmt\Property) {
                $data['properties'][] = $this->extractProperty($stmt);
            } elseif ($stmt instanceof Stmt\ClassMethod) {
                $data['methods'][] = $this->extractMethod($stmt);
            }
        }

        return $data;
    }

    private function extractInterface(Stmt\Interface_ $interface): array
    {
        $data = [
            'name' => $interface->name->toString(),
            'extends' => [],
            'methods' => [],
            'constants' => [],
            'startLine' => $interface->getStartLine(),
            'endLine' => $interface->getEndLine(),
        ];

        foreach ($interface->extends as $extend) {
            $data['extends'][] = $extend->toString();
        }

        foreach ($interface->stmts as $stmt) {
            if ($stmt instanceof Stmt\ClassMethod) {
                $data['methods'][] = $this->extractMethod($stmt);
            } elseif ($stmt instanceof Stmt\ClassConst) {
                foreach ($stmt->consts as $const) {
                    $data['constants'][] = [
                        'name' => $const->name->toString(),
                    ];
                }
            }
        }

        return $data;
    }

    private function extractProperty(Stmt\Property $prop): array
    {
        $property = [
            'name' => $prop->props[0]->name->toString(),
            'visibility' => $this->getVisibility($prop),
            'isStatic' => $prop->isStatic(),
            'type' => null,
            'startLine' => $prop->getStartLine(),
        ];

        if ($prop->type) {
            $property['type'] = $this->getTypeName($prop->type);
        }

        return $property;
    }

    private function extractMethod(Stmt\ClassMethod $method): array
    {
        $data = [
            'name' => $method->name->toString(),
            'visibility' => $this->getMethodVisibility($method),
            'isStatic' => $method->isStatic(),
            'isAbstract' => $method->isAbstract(),
            'isFinal' => $method->isFinal(),
            'parameters' => [],
            'returnType' => null,
            'startLine' => $method->getStartLine(),
            'endLine' => $method->getEndLine(),
            'calls' => [],
            'variables' => [],
        ];

        foreach ($method->params as $param) {
            $data['parameters'][] = $this->extractParameter($param);
        }

        if ($method->returnType) {
            $data['returnType'] = $this->getTypeName($method->returnType);
        }

        // Extract method body information
        if ($method->stmts) {
            $data['calls'] = $this->extractMethodCalls($method->stmts);
            $data['variables'] = $this->extractVariables($method->stmts);
        }

        return $data;
    }

    private function extractFunction(Stmt\Function_ $func): array
    {
        $data = [
            'name' => $func->name->toString(),
            'parameters' => [],
            'returnType' => null,
            'startLine' => $func->getStartLine(),
            'endLine' => $func->getEndLine(),
        ];

        foreach ($func->params as $param) {
            $data['parameters'][] = $this->extractParameter($param);
        }

        if ($func->returnType) {
            $data['returnType'] = $this->getTypeName($func->returnType);
        }

        return $data;
    }

    private function extractParameter(Node\Param $param): array
    {
        $data = [
            'name' => '$' . $param->var->name,
            'type' => null,
            'isVariadic' => $param->variadic,
            'byReference' => $param->byRef,
            'hasDefault' => $param->default !== null,
        ];

        if ($param->type) {
            $data['type'] = $this->getTypeName($param->type);
        }

        return $data;
    }

    private function extractMethodCalls(array $stmts): array
    {
        $calls = [];
        
        $traverser = new NodeTraverser();
        $visitor = new class($calls) extends NodeVisitorAbstract {
            private array $calls;

            public function __construct(array &$calls)
            {
                $this->calls = &$calls;
            }

            public function enterNode(Node $node)
            {
                if ($node instanceof Expr\MethodCall) {
                    $call = [
                        'type' => 'method',
                        'method' => $node->name instanceof Node\Identifier ? $node->name->toString() : '(dynamic)',
                        'line' => $node->getStartLine(),
                    ];
                    
                    if ($node->var instanceof Expr\Variable) {
                        $call['object'] = '$' . ($node->var->name instanceof Node\Identifier ? $node->var->name->toString() : $node->var->name);
                    } elseif ($node->var instanceof Expr\PropertyFetch) {
                        $call['object'] = '$this->' . ($node->var->name instanceof Node\Identifier ? $node->var->name->toString() : '(dynamic)');
                    }
                    
                    $this->calls[] = $call;
                } elseif ($node instanceof Expr\StaticCall) {
                    $this->calls[] = [
                        'type' => 'static',
                        'class' => $node->class instanceof Node\Name ? $node->class->toString() : '(dynamic)',
                        'method' => $node->name instanceof Node\Identifier ? $node->name->toString() : '(dynamic)',
                        'line' => $node->getStartLine(),
                    ];
                } elseif ($node instanceof Expr\FuncCall) {
                    $this->calls[] = [
                        'type' => 'function',
                        'function' => $node->name instanceof Node\Name ? $node->name->toString() : '(dynamic)',
                        'line' => $node->getStartLine(),
                    ];
                }
                return null;
            }
        };

        $traverser->addVisitor($visitor);
        $traverser->traverse($stmts);

        return $calls;
    }

    private function extractVariables(array $stmts): array
    {
        $variables = [];
        
        $traverser = new NodeTraverser();
        $visitor = new class($variables) extends NodeVisitorAbstract {
            private array $variables;

            public function __construct(array &$variables)
            {
                $this->variables = &$variables;
            }

            public function enterNode(Node $node)
            {
                if ($node instanceof Expr\Assign && $node->var instanceof Expr\Variable) {
                    $name = $node->var->name;
                    if (is_string($name)) {
                        $this->variables['$' . $name] = [
                            'line' => $node->getStartLine(),
                        ];
                    }
                }
                return null;
            }
        };

        $traverser->addVisitor($visitor);
        $traverser->traverse($stmts);

        return array_keys($variables);
    }

    private function getVisibility($node): string
    {
        if ($node->isPublic()) return 'public';
        if ($node->isProtected()) return 'protected';
        if ($node->isPrivate()) return 'private';
        return 'public';
    }

    private function getMethodVisibility(Stmt\ClassMethod $method): string
    {
        if ($method->isPublic()) return 'public';
        if ($method->isProtected()) return 'protected';
        if ($method->isPrivate()) return 'private';
        return 'public';
    }

    private function getTypeName($type): string
    {
        if ($type instanceof Node\Identifier) {
            return $type->toString();
        }
        if ($type instanceof Node\Name) {
            return $type->toString();
        }
        if ($type instanceof Node\NullableType) {
            return '?' . $this->getTypeName($type->type);
        }
        if ($type instanceof Node\UnionType) {
            $types = array_map(fn($t) => $this->getTypeName($t), $type->types);
            return implode('|', $types);
        }
        if ($type instanceof Node\IntersectionType) {
            $types = array_map(fn($t) => $this->getTypeName($t), $type->types);
            return implode('&', $types);
        }
        return 'mixed';
    }

    public function getMethodAST(string $code, string $methodName): ?array
    {
        try {
            $ast = $this->parser->parse($code);
            if ($ast === null) {
                return null;
            }

            $methodNode = $this->findMethod($ast, $methodName);
            if (!$methodNode) {
                return null;
            }

            return $this->analyzeMethodFlow($methodNode);
        } catch (Error $e) {
            return null;
        }
    }

    private function findMethod(array $ast, string $methodName): ?Stmt\ClassMethod
    {
        foreach ($ast as $node) {
            if ($node instanceof Stmt\Namespace_) {
                foreach ($node->stmts as $stmt) {
                    if ($stmt instanceof Stmt\Class_) {
                        foreach ($stmt->stmts as $classStmt) {
                            if ($classStmt instanceof Stmt\ClassMethod && 
                                $classStmt->name->toString() === $methodName) {
                                return $classStmt;
                            }
                        }
                    }
                }
            } elseif ($node instanceof Stmt\Class_) {
                foreach ($node->stmts as $classStmt) {
                    if ($classStmt instanceof Stmt\ClassMethod && 
                        $classStmt->name->toString() === $methodName) {
                        return $classStmt;
                    }
                }
            }
        }
        return null;
    }

    public function analyzeMethodFlow(Stmt\ClassMethod $method): array
    {
        $flow = [
            'name' => $method->name->toString(),
            'nodes' => [],
            'edges' => [],
        ];

        $nodeId = 0;
        $flow['nodes'][] = [
            'id' => $nodeId++,
            'type' => 'start',
            'label' => 'Start: ' . $method->name->toString() . '()',
        ];

        if ($method->stmts) {
            $lastNodeId = $this->processStatements($method->stmts, $flow, $nodeId, 0);
            $flow['nodes'][] = [
                'id' => $lastNodeId,
                'type' => 'end',
                'label' => 'End',
            ];
            $flow['edges'][] = [
                'from' => $lastNodeId - 1,
                'to' => $lastNodeId,
            ];
        }

        return $flow;
    }

    private function processStatements(array $stmts, array &$flow, int &$nodeId, int $parentId): int
    {
        $prevId = $parentId;

        foreach ($stmts as $stmt) {
            $currentId = $nodeId++;

            if ($stmt instanceof Stmt\If_) {
                $conditionStr = $this->nodeToString($stmt->cond);
                $flow['nodes'][] = [
                    'id' => $currentId,
                    'type' => 'condition',
                    'label' => 'If: ' . $this->truncate($conditionStr, 40),
                    'line' => $stmt->getStartLine(),
                ];
                $flow['edges'][] = ['from' => $prevId, 'to' => $currentId];

                // Process true branch
                $trueEndId = $nodeId++;
                $flow['nodes'][] = [
                    'id' => $trueEndId,
                    'type' => 'block',
                    'label' => 'Then block',
                    'line' => $stmt->getStartLine(),
                ];
                $flow['edges'][] = ['from' => $currentId, 'to' => $trueEndId, 'label' => 'true'];

                // Process false/else branch
                if ($stmt->else) {
                    $falseEndId = $nodeId++;
                    $flow['nodes'][] = [
                        'id' => $falseEndId,
                        'type' => 'block',
                        'label' => 'Else block',
                        'line' => $stmt->else->getStartLine(),
                    ];
                    $flow['edges'][] = ['from' => $currentId, 'to' => $falseEndId, 'label' => 'false'];
                    
                    // Merge point
                    $mergeId = $nodeId++;
                    $flow['nodes'][] = [
                        'id' => $mergeId,
                        'type' => 'merge',
                        'label' => 'Merge',
                    ];
                    $flow['edges'][] = ['from' => $trueEndId, 'to' => $mergeId];
                    $flow['edges'][] = ['from' => $falseEndId, 'to' => $mergeId];
                    $prevId = $mergeId;
                } else {
                    $prevId = $trueEndId;
                }

            } elseif ($stmt instanceof Stmt\Foreach_) {
                $flow['nodes'][] = [
                    'id' => $currentId,
                    'type' => 'loop',
                    'label' => 'Foreach loop',
                    'line' => $stmt->getStartLine(),
                ];
                $flow['edges'][] = ['from' => $prevId, 'to' => $currentId];
                $prevId = $currentId;

            } elseif ($stmt instanceof Stmt\For_) {
                $flow['nodes'][] = [
                    'id' => $currentId,
                    'type' => 'loop',
                    'label' => 'For loop',
                    'line' => $stmt->getStartLine(),
                ];
                $flow['edges'][] = ['from' => $prevId, 'to' => $currentId];
                $prevId = $currentId;

            } elseif ($stmt instanceof Stmt\While_) {
                $conditionStr = $this->nodeToString($stmt->cond);
                $flow['nodes'][] = [
                    'id' => $currentId,
                    'type' => 'loop',
                    'label' => 'While: ' . $this->truncate($conditionStr, 30),
                    'line' => $stmt->getStartLine(),
                ];
                $flow['edges'][] = ['from' => $prevId, 'to' => $currentId];
                $prevId = $currentId;

            } elseif ($stmt instanceof Stmt\Return_) {
                $returnVal = $stmt->expr ? $this->nodeToString($stmt->expr) : 'void';
                $flow['nodes'][] = [
                    'id' => $currentId,
                    'type' => 'return',
                    'label' => 'Return: ' . $this->truncate($returnVal, 30),
                    'line' => $stmt->getStartLine(),
                ];
                $flow['edges'][] = ['from' => $prevId, 'to' => $currentId];
                $prevId = $currentId;

            } elseif ($stmt instanceof Stmt\Throw_) {
                $flow['nodes'][] = [
                    'id' => $currentId,
                    'type' => 'exception',
                    'label' => 'Throw exception',
                    'line' => $stmt->getStartLine(),
                ];
                $flow['edges'][] = ['from' => $prevId, 'to' => $currentId];
                $prevId = $currentId;

            } elseif ($stmt instanceof Stmt\TryCatch) {
                $flow['nodes'][] = [
                    'id' => $currentId,
                    'type' => 'try',
                    'label' => 'Try block',
                    'line' => $stmt->getStartLine(),
                ];
                $flow['edges'][] = ['from' => $prevId, 'to' => $currentId];
                
                foreach ($stmt->catches as $catch) {
                    $catchId = $nodeId++;
                    $types = array_map(fn($t) => $t->toString(), $catch->types);
                    $flow['nodes'][] = [
                        'id' => $catchId,
                        'type' => 'catch',
                        'label' => 'Catch: ' . implode('|', $types),
                        'line' => $catch->getStartLine(),
                    ];
                    $flow['edges'][] = ['from' => $currentId, 'to' => $catchId, 'label' => 'exception'];
                }
                $prevId = $currentId;

            } elseif ($stmt instanceof Stmt\Expression) {
                $exprStr = $this->nodeToString($stmt->expr);
                $flow['nodes'][] = [
                    'id' => $currentId,
                    'type' => 'statement',
                    'label' => $this->truncate($exprStr, 50),
                    'line' => $stmt->getStartLine(),
                ];
                $flow['edges'][] = ['from' => $prevId, 'to' => $currentId];
                $prevId = $currentId;

            } else {
                $nodeId--; // Don't count this node
            }
        }

        return $prevId;
    }

    private function nodeToString(Node $node): string
    {
        if ($node instanceof Expr\Variable) {
            return '$' . (is_string($node->name) ? $node->name : '{expr}');
        }
        if ($node instanceof Expr\PropertyFetch) {
            return $this->nodeToString($node->var) . '->' . 
                   ($node->name instanceof Node\Identifier ? $node->name->toString() : '{expr}');
        }
        if ($node instanceof Expr\MethodCall) {
            return $this->nodeToString($node->var) . '->' . 
                   ($node->name instanceof Node\Identifier ? $node->name->toString() : '{expr}') . '()';
        }
        if ($node instanceof Expr\StaticCall) {
            $class = $node->class instanceof Node\Name ? $node->class->toString() : '{class}';
            $method = $node->name instanceof Node\Identifier ? $node->name->toString() : '{method}';
            return $class . '::' . $method . '()';
        }
        if ($node instanceof Expr\FuncCall) {
            $name = $node->name instanceof Node\Name ? $node->name->toString() : '{func}';
            return $name . '()';
        }
        if ($node instanceof Expr\Assign) {
            return $this->nodeToString($node->var) . ' = ' . $this->nodeToString($node->expr);
        }
        if ($node instanceof Expr\BinaryOp) {
            return $this->nodeToString($node->left) . ' ' . $this->getOperator($node) . ' ' . $this->nodeToString($node->right);
        }
        if ($node instanceof Node\Scalar\String_) {
            return '"' . $this->truncate($node->value, 20) . '"';
        }
        if ($node instanceof Node\Scalar\Int_ || $node instanceof Node\Scalar\Float_) {
            return (string) $node->value;
        }
        if ($node instanceof Expr\Array_) {
            return '[array]';
        }
        if ($node instanceof Expr\New_) {
            $class = $node->class instanceof Node\Name ? $node->class->toString() : '{class}';
            return 'new ' . $class . '()';
        }
        if ($node instanceof Expr\Ternary) {
            return $this->nodeToString($node->cond) . ' ? ... : ...';
        }
        
        return '{expression}';
    }

    private function getOperator(Expr\BinaryOp $node): string
    {
        return match (true) {
            $node instanceof Expr\BinaryOp\Equal => '==',
            $node instanceof Expr\BinaryOp\Identical => '===',
            $node instanceof Expr\BinaryOp\NotEqual => '!=',
            $node instanceof Expr\BinaryOp\NotIdentical => '!==',
            $node instanceof Expr\BinaryOp\Greater => '>',
            $node instanceof Expr\BinaryOp\GreaterOrEqual => '>=',
            $node instanceof Expr\BinaryOp\Smaller => '<',
            $node instanceof Expr\BinaryOp\SmallerOrEqual => '<=',
            $node instanceof Expr\BinaryOp\BooleanAnd => '&&',
            $node instanceof Expr\BinaryOp\BooleanOr => '||',
            $node instanceof Expr\BinaryOp\Plus => '+',
            $node instanceof Expr\BinaryOp\Minus => '-',
            $node instanceof Expr\BinaryOp\Mul => '*',
            $node instanceof Expr\BinaryOp\Div => '/',
            $node instanceof Expr\BinaryOp\Concat => '.',
            default => 'op',
        };
    }

    private function truncate(string $str, int $length): string
    {
        $str = str_replace(["\n", "\r", "\t"], ' ', $str);
        $str = preg_replace('/\s+/', ' ', $str);
        if (strlen($str) > $length) {
            return substr($str, 0, $length - 3) . '...';
        }
        return $str;
    }
}

