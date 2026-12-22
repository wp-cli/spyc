<?php

use Mustangostang\Spyc;
use WP_CLI\Tests\TestCase;

/**
 * @param mixed $a
 * @return array<mixed>
 */
function roundTrip($a) { return Spyc::YAMLLoad(Spyc::YAMLDump(array('x' => $a))); }


class RoundTripTest extends TestCase {

    public function testNull(): void {
      $this->assertEquals (array ('x' => null), roundTrip (null));
    }

    public function testY(): void {
      $this->assertEquals (array ('x' => 'y'), roundTrip ('y'));
    }
    
    public function testExclam(): void {
      $this->assertEquals (array ('x' => '!yeah'), roundTrip ('!yeah'));
    }

    public function test5(): void {
      $this->assertEquals (array ('x' => '5'), roundTrip ('5'));
    }

    public function testSpaces(): void {
      $this->assertEquals (array ('x' => 'x '), roundTrip ('x '));
    }
    
    public function testApostrophes(): void {
      $this->assertEquals (array ('x' => "'biz'"), roundTrip ("'biz'"));
    }

    public function testNewLines(): void {
      $this->assertSame(array('x' => "\n"), roundTrip("\n"));
      $this->assertSame(array('x' => '\n'), roundTrip('\n'));
      $this->assertSame(array('x' => 'foo: \n'), roundTrip('foo: \n'));
      $this->assertSame(array('x' => "it's \\n"), roundTrip("it's \\n"));
      $this->assertSame(array('x' => "it's a\\b"), roundTrip("it's a\\b"));
      $this->assertSame(array('x' => "it's \\"), roundTrip("it's \\"));
    }

    public function testHashes(): void {
      $this->assertEquals (array ('x' => array ("#color" => '#fff')), roundTrip (array ("#color" => '#fff')));
    }

    public function testPreserveString(): void {
      $result1 = roundTrip ('0');
      $result2 = roundTrip ('true');
      $this->assertTrue (is_string ($result1['x']));
      $this->assertTrue (is_string ($result2['x']));
    }

    public function testPreserveBool(): void {
      $result = roundTrip (true);
      $this->assertTrue (is_bool ($result['x']));
    }

    public function testPreserveInteger(): void {
      $result = roundTrip (0);
      $this->assertTrue (is_int ($result['x']));
    }

    public function testWordWrap(): void {
      $this->assertEquals (array ('x' => "aaaaaaaaaaaaaaaaaaaaaaaaaaaa  bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb"), roundTrip ("aaaaaaaaaaaaaaaaaaaaaaaaaaaa  bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb"));
    }

    public function testABCD(): void {
      $this->assertEquals (array ('a', 'b', 'c', 'd'), Spyc::YAMLLoad(Spyc::YAMLDump(array('a', 'b', 'c', 'd'))));
    }
    
    public function testABCD2(): void {
        $a = array('a', 'b', 'c', 'd'); // Create a simple list
        $b = Spyc::YAMLDump($a);        // Dump the list as YAML
        $c = Spyc::YAMLLoad($b);        // Load the dumped YAML
        $d = Spyc::YAMLDump($c);        // Re-dump the data
        $this->assertSame($b, $d);
    }

    public function testZeroKeyAfterNumericKey(): void {
        $data = array(
            'aliases' => array(
                2025 => array('path' => '/a'),
                0 => array('path' => '/b'),
            ),
            'empty' => array(
                1 => array('a'),
                0 => array(),
            ),
        );
        $this->assertSame($data, Spyc::YAMLLoad(Spyc::YAMLDump($data)));
    }
   
}
