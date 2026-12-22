<?php

use Mustangostang\Spyc;
use WP_CLI\Tests\TestCase;

class LoadTest extends TestCase {
    public function testQuotes(): void {
        $test_values = array(
            "adjacent '''' \"\"\"\" quotes.",
            "adjacent '''' quotes.",
            "adjacent \"\"\"\" quotes.",
        );
        foreach($test_values as $value) {
            $yaml = array($value);
            $dump = Spyc::YAMLDump ($yaml);
            $yaml_loaded = Spyc::YAMLLoad ($dump);
            $this->assertEquals ($yaml, $yaml_loaded);
        }
    }

    public function testLegacyClassAlias(): void {
        require_once dirname(__DIR__) . '/Spyc.php';
        $this->assertTrue(class_exists('Spyc', false));
        $this->assertInstanceOf(Spyc::class, new \Spyc());
    }
}
