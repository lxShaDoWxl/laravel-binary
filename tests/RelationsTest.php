<?php

namespace ShadowLib\LaravelBinary\Tests;

use PHPUnit\Framework\Attributes\Test;
use ShadowLib\LaravelBinary\Hex;
use ShadowLib\LaravelBinary\HexHelper;
use ShadowLib\LaravelBinary\Query\Grammars\MySqlGrammar as CustomMySqlGrammar;
use ShadowLib\LaravelBinary\Tests\Fixtures\ChildModel;
use ShadowLib\LaravelBinary\Tests\Fixtures\ParentModel;

class RelationsTest extends TestCase
{
    #[Test]
    public function has_many_relation_uses_hex_binding_from_parent_key()
    {
        // Persist a parent and related children, performing real DB queries
        $parent = new ParentModel;
        $parent->id = Hex::fromString('A1B2', 16);
        $parent->save();

        $child1 = new ChildModel;
        $child2 = new ChildModel;
        $parent->children()->saveMany([$child1, $child2]);

        $rel = $parent->children();
        $query = $rel->getQuery();
        $bindings = $query->getBindings();

        $this->assertNotEmpty($bindings);
        $this->assertInstanceOf(Hex::class, $bindings[0]);
        $this->assertSame('a1b20000000000000000000000000000', $bindings[0]->value());

        // Ensure the custom grammar would compile it into a proper binding form
        $grammar = new CustomMySqlGrammar;
        $this->assertSame('UNHEX(?)', $grammar->parameter($bindings[0]));

        // Execute real query and assert results
        $children = $rel->get();
        $this->assertCount(2, $children);
        $this->assertSame($child1->id, $children[0]->id);
        $this->assertSame('a1b20000000000000000000000000000', $children[0]->parent_id?->value());
        $this->assertSame('a1b20000000000000000000000000000', $children[1]->parent_id?->value());
    }

    #[Test]
    public function belongs_to_relation_uses_hex_binding_from_child_foreign_key()
    {
        // Create a parent and child, then resolve relation via real query
        $parent = new ParentModel;
        $parent->id = Hex::fromString('00FF', 16);
        $parent->save();

        $child = new ChildModel;
        //        $child->parent_id = Hex::fromString('00FF',16);
        $child->parent_id = '00FF';
        $child->save();

        $rel = $child->parent();
        $query = $rel->getQuery();
        $bindings = $query->getBindings();

        $this->assertNotEmpty($bindings);
        $this->assertInstanceOf(Hex::class, $bindings[0]);
        $this->assertSame(HexHelper::addPadding('00ff', 16), $bindings[0]->value());

        $grammar = new CustomMySqlGrammar;
        $this->assertSame('UNHEX(?)', $grammar->parameter($bindings[0]));

        // Execute and assert the relation query
        $resolvedParent = $rel->first();
        $this->assertNotNull($resolvedParent);
        $this->assertSame(HexHelper::addPadding('00ff', 16), $resolvedParent->id?->value());
    }
}
