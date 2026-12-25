<?php

use Mustangostang\Spyc;
use WP_CLI\Tests\TestCase;

class ParseTest extends TestCase {

    /** @var array<mixed> */
    protected $yaml;

    protected function set_up(): void {
      $this->yaml = spyc_load_file(dirname(__DIR__) . '/spyc.yaml');
    }

    public function testMergeHashKeys(): void {
      $Expected =  array (
        array ('step' => array('instrument' => 'Lasik 2000', 'pulseEnergy' => 5.4, 'pulseDuration' => 12, 'repetition' => 1000, 'spotSize' => '1mm')),
        array ('step' => array('instrument' => 'Lasik 2000', 'pulseEnergy' => 5.4, 'pulseDuration' => 12, 'repetition' => 1000, 'spotSize' => '2mm')),
      );
      $Actual = spyc_load_file (__DIR__ . '/indent_1.yaml');
      $this->assertEquals ($Expected, $Actual['steps']);
    }

    public function testDeathMasks(): void {
      $Expected = array ('sad' => 2, 'magnificent' => 4);
      $Actual = spyc_load_file (__DIR__ . '/indent_1.yaml');
      $this->assertEquals ($Expected, $Actual['death masks are']);
    }

    public function testDevDb(): void {
      $Expected = array ('adapter' => 'mysql', 'host' => 'localhost', 'database' => 'rails_dev');
      $Actual = spyc_load_file (__DIR__ . '/indent_1.yaml');
      $this->assertEquals ($Expected, $Actual['development']);
    }

    public function testNumericKey(): void {
      $this->assertEquals ("Ooo, a numeric key!", $this->yaml[1040]);
    }

    public function testMappingsString(): void {
      $this->assertEquals ("Anyone's name, really.", $this->yaml['String']);
    }

    public function testMappingsInt(): void {
      $this->assertSame (13, $this->yaml['Int']);
    }

    public function testMappingsHex(): void {
      $this->assertSame (243, $this->yaml['Hex']);
      $this->assertSame ('f0xf3', $this->yaml['BadHex']);
    }

    public function testMappingsBooleanTrue(): void {
      $this->assertTrue ($this->yaml['True']);
    }

    public function testMappingsBooleanFalse(): void {
      $this->assertFalse ($this->yaml['False']);
    }

    public function testMappingsZero(): void {
      $this->assertSame (0, $this->yaml['Zero']);
    }

    public function testMappingsNull(): void {
      $this->assertNull ($this->yaml['Null']);
    }

    public function testMappingsNotNull(): void {
      $this->assertSame ('null', $this->yaml['NotNull']);
    }

    public function testMappingsFloat(): void {
      $this->assertSame (5.34, $this->yaml['Float']);
    }

    public function testMappingsNegative(): void {
      $this->assertSame (-90, $this->yaml['Negative']);
    }

    public function testMappingsSmallFloat(): void {
      $this->assertSame (0.7, $this->yaml['SmallFloat']);
    }

    public function testNewline(): void {
      $this->assertSame ('\n', $this->yaml['NewLine']);
    }

    public function testQuotedNewline(): void {
      $this->assertSame ("\n", $this->yaml['QuotedNewLine']);
    }

    public function testSeq0(): void {
      $this->assertEquals ("PHP Class", $this->yaml[0]);
    }

    public function testSeq1(): void {
      $this->assertEquals ("Basic YAML Loader", $this->yaml[1]);
    }

    public function testSeq2(): void {
      $this->assertEquals ("Very Basic YAML Dumper", $this->yaml[2]);
    }

    public function testSeq3(): void {
      $this->assertEquals (array("YAML is so easy to learn.",
											"Your config files will never be the same."), $this->yaml[3]);
    }

    public function testSeqMap(): void {
      $this->assertEquals (array("cpu" => "1.5ghz", "ram" => "1 gig",
											"os" => "os x 10.4.1"), $this->yaml[4]);
    }

    public function testMappedSequence(): void {
      $this->assertEquals (array("yaml.org", "php.net"), $this->yaml['domains']);
    }

    public function testAnotherSequence(): void {
      $this->assertEquals (array("program" => "Adium", "platform" => "OS X",
											"type" => "Chat Client"), $this->yaml[5]);
    }

    public function testFoldedBlock(): void {
      $this->assertEquals ("There isn't any time for your tricks!\nDo you understand?", $this->yaml['no time']);
    }

    public function testLiteralAsMapped(): void {
      $this->assertEquals ("There is nothing but time\nfor your tricks.", $this->yaml['some time']);
    }

    public function testCrazy(): void {
      $this->assertEquals (array( array("name" => "spartan", "notes" =>
																			array( "Needs to be backed up",
																						 "Needs to be normalized" ),
																			 "type" => "mysql" )), $this->yaml['databases']);
    }

    public function testColons(): void {
      $this->assertEquals ("like", $this->yaml["if: you'd"]);
    }

    public function testInline(): void {
      $this->assertEquals (array("One", "Two", "Three", "Four"), $this->yaml[6]);
    }

    public function testNestedInline(): void {
      $this->assertEquals (array("One", array("Two", "And", "Three"), "Four", "Five"), $this->yaml[7]);
    }

    public function testNestedNestedInline(): void {
      $this->assertEquals (array( "This", array("Is", "Getting", array("Ridiculous", "Guys")),
									"Seriously", array("Show", "Mercy")), $this->yaml[8]);
    }

    public function testInlineMappings(): void {
      $this->assertEquals (array("name" => "chris", "age" => "young", "brand" => "lucky strike"), $this->yaml[9]);
    }

    public function testNestedInlineMappings(): void {
      $this->assertEquals (array("name" => "mark", "age" => "older than chris",
											 "brand" => array("marlboro", "lucky strike")), $this->yaml[10]);
    }

    public function testReferences(): void {
      $this->assertEquals (array('Perl', 'Python', 'PHP', 'Ruby'), $this->yaml['dynamic languages']);
    }

    public function testReferences2(): void {
      $this->assertEquals (array('C/C++', 'Java'), $this->yaml['compiled languages']);
    }

    public function testReferences3(): void {
      $this->assertEquals (array(
																		array('Perl', 'Python', 'PHP', 'Ruby'),
																		array('C/C++', 'Java')
																	 ), $this->yaml['all languages']);
    }

    public function testEscapedQuotes(): void {
      $this->assertEquals ("you know, this shouldn't work.  but it does.", $this->yaml[11]);
    }

    public function testEscapedQuotes_2(): void {
      $this->assertEquals ( "that's my value.", $this->yaml[12]);
    }

    public function testEscapedQuotes_3(): void {
      $this->assertEquals ("again, that's my value.", $this->yaml[13]);
    }

    public function testQuotes(): void {
      $this->assertEquals ("here's to \"quotes\", boss.", $this->yaml[14]);
    }

    public function testQuoteSequence(): void {
      $this->assertEquals ( array( 'name' => "Foo, Bar's", 'age' => 20), $this->yaml[15]);
    }

    public function testShortSequence(): void {
      $this->assertEquals (array( 0 => "a", 1 => array (0 => 1, 1 => 2), 2 => "b"), $this->yaml[16]);
    }

    public function testQuotedNewlines(): void {
      $this->assertEquals ("First line\nSecond line\nThird line", $this->yaml[17]);
    }

    public function testHash_1(): void {
      $this->assertEquals ("Hash", $this->yaml['hash_1']);
    }

    public function testHash_2(): void {
      $this->assertEquals ('Hash #and a comment', $this->yaml['hash_2']);
    }

    public function testHash_3(): void {
      $this->assertEquals ('Hash (#) can appear in key too', $this->yaml['hash#3']);
    }

    public function testEndloop(): void {
      $this->assertEquals ("Does this line in the end indeed make Spyc go to an infinite loop?", $this->yaml['endloop']);
    }

    public function testReallyLargeNumber(): void {
      $this->assertEquals ('115792089237316195423570985008687907853269984665640564039457584007913129639936', $this->yaml['a_really_large_number']);
    }

    public function testFloatWithZeros(): void {
      $this->assertSame ('1.0', $this->yaml['float_test']);
    }

    public function testFloatWithQuotes(): void {
      $this->assertSame ('1.0', $this->yaml['float_test_with_quotes']);
    }

    public function testFloatInverse(): void {
      $this->assertEquals ('001', $this->yaml['float_inverse_test']);
    }

    public function testIntArray(): void {
      $this->assertEquals (array (1, 2, 3), $this->yaml['int array']);
    }

    public function testArrayOnSeveralLines(): void {
      $this->assertEquals (array (0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19), $this->yaml['array on several lines']);
    }

    public function testArrayWithCommas(): void {
      $this->assertEquals(array (0, 1), $this->yaml['array with commas']);
    }

    public function testmoreLessKey(): void {
      $this->assertEquals ('<value>', $this->yaml['morelesskey']);
    }

    public function testArrayOfZero(): void {
      $this->assertSame (array(0), $this->yaml['array_of_zero']);
    }

    public function testSophisticatedArrayOfZero(): void {
      $this->assertSame (array('rx' => array ('tx' => array (0))), $this->yaml['sophisticated_array_of_zero']);
    }

    public function testSwitches(): void {
      $this->assertEquals (array (array ('row' => 0, 'col' => 0, 'func' => array ('tx' => array(0, 1)))), $this->yaml['switches']);
    }

    public function testEmptySequence(): void {
      $this->assertSame (array(), $this->yaml['empty_sequence']);
    }

    public function testEmptyHash(): void {
      $this->assertSame (array(), $this->yaml['empty_hash']);
    }

    public function testEmptykey(): void {
      $this->assertSame (array('' => array ('key' => 'value')), $this->yaml['empty_key']);
    }

    public function testMultilines(): void {
      $this->assertSame (array(array('type' => 'SomeItem', 'values' => array ('blah', 'blah', 'blah', 'blah'), 'ints' => array(2, 54, 12, 2143))), $this->yaml['multiline_items']);
    }

    public function testManyNewlines(): void {
      $this->assertSame ("A quick\nfox\n\n\njumped\nover\n\n\n\n\n\na lazy\n\n\n\ndog", $this->yaml['many_lines']);
    }

    public function testWerte(): void {
      $this->assertSame (array ('1' => 'nummer 1', '0' => 'Stunde 0'), $this->yaml['werte']);
    }

    /* public function testNoIndent() {
      $this->assertSame (array(
        array ('record1'=>'value1'),
        array ('record2'=>'value2')
      )
      , $this->yaml['noindent_records']);
    } */

    public function testColonsInKeys(): void {
      $this->assertSame (array (1000), $this->yaml['a:1']);
    }

    public function testColonsInKeys2(): void {
      $this->assertSame (array (2000), $this->yaml['a:2']);
    }

    public function testUnquotedColonsInKeys(): void {
        $this->assertSame (array (3000), $this->yaml['a:3']);
    }

    public function testComplicatedKeyWithColon(): void {
        $this->assertSame(array("a:b:''test'" => 'value'), $this->yaml['complex_unquoted_key']);
    }

    public function testKeysInMappedValueException(): void {
        $this->expectException(\Exception::class);
        Spyc::YAMLLoad('x: y: z:');
    }

    public function testKeysInValueException(): void {
        $this->expectException(\Exception::class);
        Spyc::YAMLLoad('x: y: z');
    }

    public function testSpecialCharacters(): void {
      $this->assertSame ('[{]]{{]]', $this->yaml['special_characters']);
    }

    public function testAngleQuotes(): void {
      $Quotes = Spyc::YAMLLoad(__DIR__ . '/quotes.yaml');
      $this->assertEquals (array ('html_tags' => array ('<br>', '<p>'), 'html_content' => array ('<p>hello world</p>', 'hello<br>world'), 'text_content' => array ('hello world')),
          $Quotes);
    }

    public function testFailingColons(): void {
      $Failing = Spyc::YAMLLoad(__DIR__ . '/failing1.yaml');
      $this->assertSame (array ('MyObject' => array ('Prop1' => array ('key1:val1'))),
          $Failing);
    }

    public function testQuotesWithComments(): void {
      $Expected = 'bar';
      $Actual = spyc_load_file (__DIR__ . '/comments.yaml');
      $this->assertEquals ($Expected, $Actual['foo']);
    }

    public function testArrayWithComments(): void {
      $Expected = array ('x', 'y', 'z');
      $Actual = spyc_load_file (__DIR__ . '/comments.yaml');
      $this->assertEquals ($Expected, $Actual['arr']);
    }

    public function testAfterArrayWithKittens(): void {
      $Expected = 'kittens';
      $Actual = spyc_load_file (__DIR__ . '/comments.yaml');
      $this->assertEquals ($Expected, $Actual['bar']);
    }

    // Plain characters http://www.yaml.org/spec/1.2/spec.html#id2789510
    public function testKai(): void {
      $Expected = array('-example' => 'value');
      $Actual = spyc_load_file (__DIR__ . '/indent_1.yaml');
      $this->assertEquals ($Expected, $Actual['kai']);
    }

    public function testKaiList(): void {
      $Expected = array ('-item', '-item', '-item');
      $Actual = spyc_load_file (__DIR__ . '/indent_1.yaml');
      $this->assertEquals ($Expected, $Actual['kai_list_of_items']);
    }

    public function testDifferentQuoteTypes(): void {
      $expected = array ('Something', "", "", "Something else");
      $this->assertSame ($expected, $this->yaml['invoice']);
    }

    public function testDifferentQuoteTypes2(): void {
      $expected = array ('Something', "Nothing", "Anything", "Thing");
      $this->assertSame ($expected, $this->yaml['quotes']);
    }

    // Separation spaces http://www.yaml.org/spec/1.2/spec.html#id2778394
    public function testMultipleArrays(): void {
      $expected = array(array(array('x')));
      $this->assertSame($expected, Spyc::YAMLLoad("- - - x"));
    }

    public function testZeroMappedKeyAfterNumericKey(): void {
      $yaml = "aliases:\n  2025:\n    path: /a\n  0:\n    path: /b\n  2026:\n    path: /c\n";
      $expected = array(
        'aliases' => array(
          2025 => array('path' => '/a'),
          0 => array('path' => '/b'),
          2026 => array('path' => '/c'),
        ),
      );
      $this->assertSame($expected, Spyc::YAMLLoadString($yaml));

      // Quoted zero keys.
      $doubleQuoted = "aliases:\n  2025:\n    path: /a\n  \"0\":\n    path: /b\n";
      $singleQuoted = "aliases:\n  2025:\n    path: /a\n  '0':\n    path: /b\n";
      $expectedQuoted = array(
        'aliases' => array(
          2025 => array('path' => '/a'),
          0 => array('path' => '/b'),
        ),
      );
      $this->assertSame($expectedQuoted, Spyc::YAMLLoadString($doubleQuoted));
      $this->assertSame($expectedQuoted, Spyc::YAMLLoadString($singleQuoted));

      // Root-level, nested zero keys, empty mapped value, and sequence children.
      $root = "2025:\n  path: /a\n0:\n  1:\n    - x\n  0:\n    - z\n";
      $this->assertSame(
        array(
          2025 => array('path' => '/a'),
          0 => array(
            1 => array('x'),
            0 => array('z'),
          ),
        ),
        Spyc::YAMLLoadString($root)
      );

      $empty = "1: a\n0:\n";
      $this->assertSame(array(1 => 'a', 0 => ''), Spyc::YAMLLoadString($empty));

      // Duplicate zero key overwrites key 0 instead of appending.
      $duplicate = "0:\n  path: /a\n2025:\n  path: /b\n0:\n  path: /c\n";
      $this->assertSame(
        array(
          0 => array('path' => '/c'),
          2025 => array('path' => '/b'),
        ),
        Spyc::YAMLLoadString($duplicate)
      );

      // Anchor/alias and trailing comment on a zero mapped key.
      $comment = "1:\n  a: 1\n0: # trailing comment\n  a: 0\n";
      $this->assertSame(
        array(1 => array('a' => 1), 0 => array('a' => 0)),
        Spyc::YAMLLoadString($comment)
      );

      $alias = "base: &base\n  a: 1\nitems:\n  2:\n    a: 2\n  0: *base\n";
      $this->assertSame(
        array(
          'base' => array('a' => 1),
          'items' => array(2 => array('a' => 2), 0 => array('a' => 1)),
        ),
        Spyc::YAMLLoadString($alias)
      );
    }

    public function testZeroKeyWithInlineJsonAndArrayValues(): void {
      $this->assertSame(
        array(2025 => array('path' => '/a'), 0 => array('path' => '/b')),
        Spyc::YAMLLoadString("2025: {\"path\": \"/a\"}\n0: {\"path\": \"/b\"}\n")
      );
      $this->assertSame(
        array('items' => array(2 => array('a'), 0 => array('b', 'c'))),
        Spyc::YAMLLoadString("items:\n  2: [\"a\"]\n  0: [\"b\", \"c\"]\n")
      );
      $this->assertSame(
        array(1 => array('a'), 0 => array()),
        Spyc::YAMLLoadString("1: [\"a\"]\n0: []\n")
      );
      $this->assertSame(
        array(1 => array('a'), 0 => array()),
        Spyc::YAMLLoadString("1: [\"a\"]\n0: [ ]\n")
      );
      $this->assertSame(
        array(1 => array('a' => 1), 0 => array()),
        Spyc::YAMLLoadString("1: {\"a\": 1}\n0: {}\n")
      );
    }

    public function testZeroKeyInMappedSequenceAndLiteralBlock(): void {
      $seq = "- 1:\n    a: 1\n  0:\n    a: 0\n- 0:\n    a: 2\n";
      $this->assertSame(
        array(
          array(1 => array('a' => 1), 0 => array('a' => 0)),
          array(0 => array('a' => 2)),
        ),
        Spyc::YAMLLoadString($seq)
      );

      $literal = "2: first\n0: |\n  line one\n  line two\n";
      $this->assertSame(
        array(2 => 'first', 0 => "line one\nline two"),
        Spyc::YAMLLoadString($literal)
      );
    }

    public function testUnknownAliasThrowsExceptionWithoutOutput(): void {
      $this->expectException(\Exception::class);
      $this->expectExceptionMessage('Bad group name: missing.');
      Spyc::YAMLLoadString("foo: *missing\n");
    }

    public function testDanglingAliasThrowsException(): void {
      $this->expectException(\Exception::class);
      $this->expectExceptionMessage('Bad group name: b.');
      Spyc::YAMLLoadString("a:\n  b: &b\n    x: 1\na: scalar\nc: *b\n");
    }

    public function testAliasDoesNotLeakAcrossLoadsOnSameInstance(): void {
      $spyc = new Spyc();
      $this->assertSame(
        array('base' => array('a' => 1), 'copy' => array('a' => 1)),
        $spyc->load("base: &base\n  a: 1\ncopy: *base\n")
      );

      $this->expectException(\Exception::class);
      $this->expectExceptionMessage('Bad group name: base.');
      $spyc->load("copy: *base\n");
    }

    public function testAliasExpansionLimitPreventsBillionLaughs(): void {
      $yaml = "a: &a\n" . str_repeat("  - lol\n", 10);
      $levels = array('a', 'b', 'c', 'd', 'e', 'f', 'g');
      for ($i = 1; $i < count($levels); $i++) {
        $prev = $levels[$i - 1];
        $curr = $levels[$i];
        $yaml .= "{$curr}: &{$curr}\n" . str_repeat("  - *{$prev}\n", 10);
      }

      $this->expectException(\Exception::class);
      $this->expectExceptionMessage('YAML alias expansion limit exceeded.');
      Spyc::YAMLLoadString($yaml);
    }

    public function testSelfReferentialAliasExpansionIsBounded(): void {
      $yaml = "a: &a\n  - seed\n" . str_repeat("  - *a\n", 25);

      $this->expectException(\Exception::class);
      $this->expectExceptionMessage('YAML alias expansion limit exceeded.');
      Spyc::YAMLLoadString($yaml);
    }

    public function testMergeKeyWithNonArrayValueIsIgnored(): void {
      $this->assertSame(
        array('b' => array('k' => 1)),
        Spyc::YAMLLoadString("b:\n  k: 1\n  <<: scalar\n")
      );
      $this->assertSame(
        array('a' => '', 'b' => array('k' => 1)),
        Spyc::YAMLLoadString("a: &empty\nb:\n  k: 1\n  <<: *empty\n")
      );
    }

    public function testInlineQuotedStringsPreserveBackreferencesAndPlaceholders(): void {
      $this->assertSame(
        array('foo' => array('$1', '$0', 'a\\\\b', '\\1')),
        Spyc::YAMLLoadString("foo: ['\$1', '\$0', 'a\\\\b', '\\1']\n")
      );
      $this->assertSame(
        array('foo' => array('a' => '$1', 'b' => '$0')),
        Spyc::YAMLLoadString("foo: {a: '\$1', b: \"\$0\"}\n")
      );
      $this->assertSame(
        array('foo' => array('YAMLString', 'other')),
        Spyc::YAMLLoadString("foo: ['YAMLString', 'other']\n")
      );
      $this->assertSame(
        array('foo' => array('YAMLString', 'a', array('b'))),
        Spyc::YAMLLoadString("foo: [YAMLString, \"a\", [b]]\n")
      );
      $this->assertSame(
        array('foo' => array('YAMLString', array(array('other')))),
        Spyc::YAMLLoadString("foo: ['YAMLString', [['other']]]\n")
      );
      $this->assertSame(
        array('foo' => array('YAMLPlaceholder_String0_', 'a')),
        Spyc::YAMLLoadString("foo: [YAMLPlaceholder_String0_, \"a\"]\n")
      );
      $this->assertSame(
        array('foo' => array('YAMLEmpty', '', '')),
        Spyc::YAMLLoadString("foo: [YAMLEmpty, \"\", '']\n")
      );
    }

    public function testTrailingLiteralBlockAtEndOfInput(): void {
      $this->assertSame(array('foo' => ''), Spyc::YAMLLoadString('foo: |'));
      $this->assertSame(array('foo' => ''), Spyc::YAMLLoadString('foo: >'));
    }

    public function testRevertLiteralPlaceHolderIgnoresNonStrings(): void {
      $this->assertSame(array('a' => null), Spyc::YAMLLoadString("a: null # |\n"));

      $spyc = new Spyc();
      $this->assertSame(
        array(null, 0, false, 'hello'),
        $spyc->revertLiteralPlaceHolder(array(null, 0, false, '___YAML_Literal_Block___'), "hello\n")
      );
    }

    public function testEmptyInlineSequenceAndZeroLineDoNotEmitNullEntry(): void {
      $this->assertSame(array(), Spyc::YAMLLoadString('[]'));
      $this->assertSame(array(), Spyc::YAMLLoadString('0'));
      $this->assertSame(array('foo' => ''), Spyc::YAMLLoadString("foo:\n  []"));
    }

    public function testInlineCommentRequiresPrecedingWhitespace(): void {
      $this->assertSame(
        array('url' => 'https://example.com/#section'),
        Spyc::YAMLLoadString("url: https://example.com/#section\n")
      );
      $this->assertSame(
        array('url' => 'https://example.com/#section'),
        Spyc::YAMLLoadString("url: https://example.com/#section # trailing comment\n")
      );
      $this->assertSame(
        array('tag' => 'foo#bar'),
        Spyc::YAMLLoadString("tag: foo#bar\n")
      );
    }

    public function testEmbeddedAmpersandAsteriskAndBracketsAreNotAliases(): void {
      $this->assertSame(
        array('url' => 'https://example.com/?a=1&foo'),
        Spyc::YAMLLoadString("url: https://example.com/?a=1&foo\n")
      );
      $this->assertSame(
        array('expr' => '2*3'),
        Spyc::YAMLLoadString("expr: 2*3\n")
      );
      $this->assertSame(
        array('foo' => array('*bar')),
        Spyc::YAMLLoadString("foo: [*bar]\n")
      );
      $this->assertSame(
        array('foo' => array('*bar')),
        Spyc::YAMLLoadString("foo: [ *bar]\n")
      );
    }

    public function testAnchorNamesPreservePreviouslySupportedNonFlowCharacters(): void {
      foreach (array('a^b', 'a`b', 'a\\b') as $name) {
        $this->assertSame(
          array('base' => array('k' => 'v'), 'copy' => array('k' => 'v')),
          Spyc::YAMLLoadString("base: &{$name}\n  k: v\ncopy: *{$name}\n")
        );
      }
    }

    public function testSingleAndDoubleQuotedEscapeSequences(): void {
      $yaml = <<<'YAML'
single_nl: '\n'
double_nl: "\n"
escaped_nl: "\\n"
backslash_then_nl: "\\\n"
win_escaped: "C:\\Users\\new"
win_unescaped: "C:\Users\pascal"
escaped_backslash_quote: "a\\\"b"
YAML;

      $this->assertSame(
        array(
          'single_nl'               => '\n',
          'double_nl'               => "\n",
          'escaped_nl'              => '\n',
          'backslash_then_nl'       => "\\\n",
          'win_escaped'             => 'C:\\Users\\new',
          'win_unescaped'           => 'C:\\Users\\pascal',
          'escaped_backslash_quote' => 'a\\"b',
        ),
        Spyc::YAMLLoadString($yaml)
      );
    }
}
