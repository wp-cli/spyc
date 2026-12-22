<?php namespace Mustangostang;
/**
   * Spyc -- A Simple PHP YAML Class
   * @version 0.6.2
   * @author Vlad Andersen <vlad.andersen@gmail.com>
   * @author Chris Wanstrath <chris@ozmm.org>
   * @link https://github.com/mustangostang/spyc/
   * @copyright Copyright 2005-2006 Chris Wanstrath, 2006-2011 Vlad Andersen
   * @license http://www.opensource.org/licenses/mit-license.php MIT License
   * @package Spyc
   */

/**
   * The Simple PHP YAML Class.
   *
   * This class can be used to read a YAML file and convert its contents
   * into a PHP array.  It currently supports a very limited subsection of
   * the YAML spec.
   *
   * Usage:
   * <code>
   *   $Spyc  = new Spyc;
   *   $array = $Spyc->load($file);
   * </code>
   * or:
   * <code>
   *   $array = Spyc::YAMLLoad($file);
   * </code>
   * or:
   * <code>
   *   $array = spyc_load_file($file);
   * </code>
   * @package Spyc
   */
class Spyc {

  // SETTINGS

  const REMPTY = "\0\0\0\0\0";

  /**
   * Maximum total number of nodes that alias references may expand to within
   * a single YAML document, guarding against exponential alias expansion.
   */
  private const MAX_ALIAS_EXPANSION_NODES = 100000;

  /**
   * Setting this to true will force YAMLDump to enclose any string value in
   * quotes.  False by default.
   *
   * @var bool
   */
  public $setting_dump_force_quotes = false;

  /**
   * Setting this to true will force YAMLLoad to use syck_load function when
   * possible. False by default.
   * @var bool
   */
  public $setting_use_syck_is_possible = false;



  /** @var int */
  private $_dumpIndent = 2;
  /** @var int */
  private $_dumpWordWrap = 40;
  /** @var string|false */
  private $_containsGroupAnchor = false;
  /** @var string|false */
  private $_containsGroupAlias = false;
  /** @var array<int, int|string> */
  private $path = array();
  /** @var array<mixed> */
  private $result = array();
  /** @var string */
  private $LiteralPlaceHolder = '___YAML_Literal_Block___';
  /** @var array<string, array<int, int|string>> */
  private $SavedGroups = array();
  /** @var int */
  private $expandedAliasNodes = 0;
  /** @var int */
  private $indent = 0;
  /**
   * Path modifier that should be applied after adding current element.
   * @var array<int, int|string>
   */
  private $delayedPath = array();

  /**
   * @access public
   * @var mixed
   */
  public $_nodeId;

/**
 * Load a valid YAML string to Spyc.
 * @param string $input
 * @return array<mixed>
 */
  public function load ($input) {
    return $this->_loadString($input);
  }

 /**
 * Load a valid YAML file to Spyc.
 * @param string $file
 * @return array<mixed>
 */
  public function loadFile ($file) {
    return $this->_load($file);
  }

  /**
     * Load YAML into a PHP array statically
     *
     * The load method, when supplied with a YAML stream (string or file),
     * will do its best to convert YAML in a file into a PHP array.  Pretty
     * simple.
     *  Usage:
     *  <code>
     *   $array = Spyc::YAMLLoad('lucky.yaml');
     *   print_r($array);
     *  </code>
     * @access public
     * @return array<mixed>
     * @param string $input Path of YAML file or string containing YAML
     */
  public static function YAMLLoad($input) {
    $Spyc = new Spyc;
    return $Spyc->_load($input);
  }

  /**
     * Load a string of YAML into a PHP array statically
     *
     * The load method, when supplied with a YAML string, will do its best
     * to convert YAML in a string into a PHP array.  Pretty simple.
     *
     * Note: use this function if you don't want files from the file system
     * loaded and processed as YAML.  This is of interest to people concerned
     * about security whose input is from a string.
     *
     *  Usage:
     *  <code>
     *   $array = Spyc::YAMLLoadString("---\n0: hello world\n");
     *   print_r($array);
     *  </code>
     * @access public
     * @return array<mixed>
     * @param string $input String containing YAML
     */
  public static function YAMLLoadString($input) {
    $Spyc = new Spyc;
    return $Spyc->_loadString($input);
  }

  /**
     * Dump YAML from PHP array statically
     *
     * The dump method, when supplied with an array, will do its best
     * to convert the array into friendly YAML.  Pretty simple.  Feel free to
     * save the returned string as nothing.yaml and pass it around.
     *
     * Oh, and you can decide how big the indent is and what the wordwrap
     * for folding is.  Pretty cool -- just pass in 'false' for either if
     * you want to use the default.
     *
     * Indent's default is 2 spaces, wordwrap's default is 40 characters.  And
     * you can turn off wordwrap by passing in 0.
     *
     * @access public
     * @return string
     * @param array<mixed>|object|scalar|null $array PHP array or value to dump
     * @param int|false $indent Pass in false to use the default, which is 2
     * @param int|false $wordwrap Pass in 0 for no wordwrap, false for default (40)
     * @param bool $no_opening_dashes Do not start YAML file with "---\n"
     */
  public static function YAMLDump($array, $indent = false, $wordwrap = false, $no_opening_dashes = false) {
    $spyc = new Spyc;
    return $spyc->dump($array, $indent, $wordwrap, $no_opening_dashes);
  }


  /**
     * Dump PHP array to YAML
     *
     * The dump method, when supplied with an array, will do its best
     * to convert the array into friendly YAML.  Pretty simple.  Feel free to
     * save the returned string as tasteful.yaml and pass it around.
     *
     * Oh, and you can decide how big the indent is and what the wordwrap
     * for folding is.  Pretty cool -- just pass in 'false' for either if
     * you want to use the default.
     *
     * Indent's default is 2 spaces, wordwrap's default is 40 characters.  And
     * you can turn off wordwrap by passing in 0.
     *
     * @access public
     * @return string
     * @param array<mixed>|object|scalar|null $array PHP array or value to dump
     * @param int|false $indent Pass in false to use the default, which is 2
     * @param int|false $wordwrap Pass in 0 for no wordwrap, false for default (40)
     * @param bool $no_opening_dashes Do not start YAML file with "---\n"
     */
  public function dump($array,$indent = false,$wordwrap = false, $no_opening_dashes = false) {
    // Dumps to some very clean YAML.  We'll have to add some more features
    // and options soon.  And better support for folding.

    // New features and options.
    if ($indent === false or !is_numeric($indent)) {
      $this->_dumpIndent = 2;
    } else {
      $this->_dumpIndent = $indent;
    }

    if ($wordwrap === false or !is_numeric($wordwrap)) {
      $this->_dumpWordWrap = 40;
    } else {
      $this->_dumpWordWrap = $wordwrap;
    }

    // New YAML document
    $string = "";
    if (!$no_opening_dashes) $string = "---\n";

    // Start at the base of the array and move through it.
    // Note: We avoid a loose `if ($array)` check because it would treat falsey scalars
    // (e.g., 0, "0", false) as empty input and skip dumping them, even though they are
    // valid values. Non-empty arrays are always truthy in PHP regardless of contents,
    // so this guard is about distinguishing "no data" (null, "", empty array) from real values.
    if ($array !== null && $array !== '' && (!is_array($array) || count($array) > 0)) {
      $array = (array)$array;
      $previous_key = -1;
      $is_sequence = self::isList($array);
      foreach ($array as $key => $value) {
        if (!isset($first_key)) $first_key = $key;
        $string .= $this->_yamlize($key,$value,0,$previous_key, $first_key, $array, $is_sequence);
        $previous_key = $key;
      }
    }
    return $string;
  }

  /**
     * Attempts to convert a key / value array item to YAML
     * @access private
     * @return string
     * @param int|string $key The name of the key
     * @param mixed $value The value of the item
     * @param int $indent The indent of the current node
     * @param int|string $previous_key
     * @param int|string $first_key
     * @param array<mixed>|null $source_array
     * @param bool|null $is_sequence
     */
  private function _yamlize($key,$value,$indent, $previous_key = -1, $first_key = 0, $source_array = null, $is_sequence = null) {
    if(is_object($value)) $value = (array)$value;
    if (is_array($value)) {
      // Since $value is already an array, empty($value) and count($value) === 0 are equivalent.
      // We use count($value) === 0 here for explicitness and consistency with the logic in dump().
      if (count($value) === 0)
        return $this->_dumpNode($key, array(), $indent, $previous_key, $first_key, $source_array, $is_sequence);
      // It has children.  What to do?
      // Make it the right kind of item
      $string = $this->_dumpNode($key, self::REMPTY, $indent, $previous_key, $first_key, $source_array, $is_sequence);
      // Add the indent
      $indent += $this->_dumpIndent;
      // Yamlize the array
      $string .= $this->_yamlizeArray($value,$indent);
    } else {
      // It doesn't have children.  Yip.
      $string = $this->_dumpNode($key, $value, $indent, $previous_key, $first_key, $source_array, $is_sequence);
    }
    return $string;
  }

  /**
     * Attempts to convert an array to YAML
     * @access private
     * @return string
     * @param array<mixed> $array The array you want to convert
     * @param int $indent The indent of the current level
     */
  private function _yamlizeArray($array,$indent) {
    $string = '';
    $previous_key = -1;
    $is_sequence = self::isList($array);
    foreach ($array as $key => $value) {
      if (!isset($first_key)) $first_key = $key;
      $string .= $this->_yamlize($key, $value, $indent, $previous_key, $first_key, $array, $is_sequence);
      $previous_key = $key;
    }
    return $string;
  }

  /**
     * Returns YAML from a key and a value
     * @access private
     * @return string
     * @param int|string $key The name of the key
     * @param mixed $value The value of the item
     * @param int $indent The indent of the current node
     * @param int|string $previous_key
     * @param int|string $first_key
     * @param array<mixed>|null $source_array
     * @param bool|null $is_sequence
     */
  private function _dumpNode($key, $value, $indent, $previous_key = -1, $first_key = 0, $source_array = null, $is_sequence = null) {
    // do some folding here, for blocks
    if (is_string ($value) && ((strpos($value,"\n") !== false || strpos($value,": ") !== false || strpos($value,"- ") !== false ||
      strpos($value,"*") !== false || strpos($value,"#") !== false || strpos($value,"<") !== false || strpos($value,">") !== false || strpos ($value, '%') !== false || strpos ($value, '  ') !== false ||
      strpos($value,"[") !== false || strpos($value,"]") !== false || strpos($value,"{") !== false || strpos($value,"}") !== false) || strpos($value,"&") !== false || strpos($value, "'") !== false || strpos($value, "!") === 0 ||
      substr ($value, -1, 1) == ':')
    ) {
      $value = $this->_doLiteralBlock($value,$indent);
    } else {
      $value  = $this->_doFolding($value,$indent);
    }

    if ($value === array()) $value = '[ ]';
    if ($value === "") $value = '""';
    if (is_string($value) && self::isTranslationWord($value)) {
      $value = $this->_doLiteralBlock($value, $indent);
    }
    if (is_string($value) && trim($value) != $value)
       $value = $this->_doLiteralBlock($value,$indent);

    if (is_bool($value)) {
       $value = $value ? "true" : "false";
    }

    if ($value === null) $value = 'null';
    if ($value === "'" . self::REMPTY . "'") $value = null;

    $spaces = str_repeat(' ',$indent);

    //if (is_int($key) && $key - 1 == $previous_key && $first_key===0) {
    if (null === $is_sequence) {
      $is_sequence = is_array ($source_array) && self::isList($source_array);
    }
    $formatted_value = is_scalar($value) ? (string) $value : '';
    if ($is_sequence) {
      // It's a sequence
      $string = $spaces.'- '.$formatted_value."\n";
    } else {
      // if ($first_key===0)  throw new \Exception('Keys are all screwy.  The first one was zero, now it\'s "'. $key .'"');
      // It's mapped
      if (is_string($key) && (strpos($key, ":") !== false || strpos($key, "#") !== false)) { $key = '"' . $key . '"'; }
      $string = rtrim ($spaces.$key.': '.$formatted_value)."\n";
    }
    return $string;
  }

  /**
     * Whether an array is a list with keys 0..n-1, which is dumped as a YAML sequence.
     *
     * Callers compute this once per array: checking it for every item made dumping
     * a list quadratic in its length.
     * @access private
     * @return bool
     * @param array<mixed> $array The array to check
     */
  private static function isList($array) {
    if (function_exists('array_is_list')) {
      // phpcs:ignore PHPCompatibility.FunctionUse.NewFunctions.array_is_listFound -- Guarded by function_exists().
      return array_is_list($array);
    }
    return array() === $array || array_keys($array) === range(0, count($array) - 1);
  }

  /**
     * Creates a literal block for dumping
     * @access private
     * @return string
     * @param string $value
     * @param int $indent The value of the indent
     */
  private function _doLiteralBlock($value,$indent) {
    if ($value === "\n") return '"\n"';
    if (strpos($value, "\n") === false && strpos($value, "'") === false) {
      return sprintf ("'%s'", $value);
    }
    if (strpos($value, "\n") === false && strpos($value, '"') === false) {
      return sprintf ('"%s"', str_replace('\\', '\\\\', $value));
    }
    $exploded = explode("\n",$value);
    $newValue = '|';
    if (isset($exploded[0]) && ($exploded[0] == "|" || $exploded[0] == "|-" || $exploded[0] == ">")) {
        $newValue = $exploded[0];
        unset($exploded[0]);
    }
    // Strip only the common leading indentation across non-empty lines so
    // relative indentation inside literal blocks is preserved.
    $min_indent = null;
    $first_indent = null;
    foreach ($exploded as $line) {
      if (trim($line) === '') {
        continue;
      }
      $line_indent = strlen($line) - strlen(ltrim($line, " \t"));
      if ($first_indent === null) {
        $first_indent = $line_indent;
      }
      if ($min_indent === null || $line_indent < $min_indent) {
        $min_indent = $line_indent;
      }
    }
    $min_indent = $min_indent ?? 0;
    // Without an explicit YAML indentation indicator (e.g. |2), a literal block
    // whose first non-empty line is more indented than a later line is invalid
    // YAML and causes loadWithSource() to strip into later lines' content.
    if ($first_indent !== null && $first_indent > $min_indent) {
      return '"' . strtr($value, array('\\' => '\\\\', '"' => '\\"', "\n" => '\\n')) . '"';
    }
    $indent += $this->_dumpIndent;
    $spaces   = str_repeat(' ',$indent);
    foreach ($exploded as $line) {
      $line = rtrim($line);
      if ($line !== '' && $min_indent > 0) {
        $line = substr($line, $min_indent);
      }
      if (strlen($line) > 1 && (strpos($line, '"') === 0 && strrpos($line, '"') == (strlen($line)-1) || strpos($line, "'") === 0 && strrpos($line, "'") == (strlen($line)-1))) {
        $line = substr($line, 1, -1);
      }
      $newValue .= "\n" . $spaces . ($line);
    }
    return $newValue;
  }

  /**
     * Folds a string of text, if necessary
     * @access private
     * @return mixed
     * @param mixed $value The string you wish to fold
     * @param int $indent The indent of the current node
     */
  private function _doFolding($value,$indent) {
    // Don't do anything if wordwrap is set to 0

    if ($this->_dumpWordWrap !== 0 && is_string ($value) && strlen($value) > $this->_dumpWordWrap) {
      $indent += $this->_dumpIndent;
      $indent = str_repeat(' ',$indent);
      $wrapped = wordwrap($value,$this->_dumpWordWrap,"\n$indent");
      $value   = ">\n".$indent.$wrapped;
    } else {
      if ($this->setting_dump_force_quotes && is_string ($value) && $value !== self::REMPTY)
        $value = '"' . strtr($value, array('\\' => '\\\\', '"' => '\\"')) . '"';
      if (is_numeric($value) && is_string($value))
        $value = '"' . $value . '"';
    }


    return $value;
  }

  /**
   * @param mixed $value
   * @return bool
   */
  private function isTrueWord($value) {
    $words = self::getTranslations(array('true', 'on', 'yes', 'y'));
    return in_array($value, $words, true);
  }

  /**
   * @param mixed $value
   * @return bool
   */
  private function isFalseWord($value) {
    $words = self::getTranslations(array('false', 'off', 'no', 'n'));
    return in_array($value, $words, true);
  }

  /**
   * @param mixed $value
   * @return bool
   */
  private function isNullWord($value) {
    $words = self::getTranslations(array('null', '~'));
    return in_array($value, $words, true);
  }

  /**
   * @param mixed $value
   * @return bool
   */
  private function isTranslationWord($value) {
    return (
      self::isTrueWord($value)  ||
      self::isFalseWord($value) ||
      self::isNullWord($value)
    );
  }

  /**
     * Coerce a string into a native type
     * Reference: http://yaml.org/type/bool.html
     * TODO: Use only words from the YAML spec.
     * @access private
     * @param string $value The value to coerce
     * @param-out string|bool|null $value
     * @return void
     */
  private function coerceValue(&$value) {
    if (self::isTrueWord($value)) {
      $value = true;
    } else if (self::isFalseWord($value)) {
      $value = false;
    } else if (self::isNullWord($value)) {
      $value = null;
    }
  }

  /**
     * Given a set of words, perform the appropriate translations on them to
     * match the YAML 1.1 specification for type coercing.
     * @param array<int, string> $words The words to translate
     * @return array<int, string>
     * @access private
     */
  private static function getTranslations(array $words) {
    $result = array();
    foreach ($words as $i) {
      $result = array_merge($result, array(ucfirst($i), strtoupper($i), strtolower($i)));
    }
    return $result;
  }

// LOADING FUNCTIONS

  /**
   * @param string $input
   * @return array<mixed>
   */
  private function _load($input) {
    $Source = $this->loadFromSource($input);
    return $this->loadWithSource($Source);
  }

  /**
   * @param string $input
   * @return array<mixed>
   */
  private function _loadString($input) {
    $Source = $this->loadFromString($input);
    return $this->loadWithSource($Source);
  }

  /**
   * @param array<int, string> $Source
   * @return array<mixed>
   */
  private function loadWithSource($Source) {
    if (empty ($Source)) return array();
    if ($this->setting_use_syck_is_possible && function_exists ('syck_load')) {
      $array = syck_load (implode ("\n", $Source));
      return is_array($array) ? $array : array();
    }

    $this->path = array();
    $this->result = array();
    $this->SavedGroups = array();
    $this->delayedPath = array();
    $this->_containsGroupAnchor = false;
    $this->_containsGroupAlias = false;
    $this->expandedAliasNodes = 0;

    $cnt = count($Source);
    for ($i = 0; $i < $cnt; $i++) {
      $line = $Source[$i];

      $this->indent = strlen($line) - strlen(ltrim($line));
      $tempPath = $this->getParentPathByIndent($this->indent);
      $line = self::stripIndent($line, $this->indent);
      if (self::isComment($line)) continue;
      if (self::isEmpty($line)) continue;
      $this->path = $tempPath;

      $literalBlock = '';
      $literalBlockStyle = self::startsLiteralBlock($line);
      if ($literalBlockStyle) {
        $line = rtrim ($line, $literalBlockStyle . " \n");
        $line .= ' '.$this->LiteralPlaceHolder;
        $literal_block_indent = isset($Source[$i+1])
          ? strlen($Source[$i+1]) - strlen(ltrim($Source[$i+1]))
          : 0;
        while (++$i < $cnt && $this->literalBlockContinues($Source[$i], $this->indent)) {
          $literalBlock = $this->addLiteralLine($literalBlock, $Source[$i], $literalBlockStyle, $literal_block_indent);
        }
        $i--;
      }

      // Strip out comments (YAML requires whitespace before an inline '#').
      if (strpos ($line, '#')) {
          $line = preg_replace('/\s+#([^"\']+)$/','',$line) ?? $line;
      }

      while (++$i < $cnt && self::greedilyNeedNextLine($line)) {
        $line = rtrim ($line, " \n\t\r") . ' ' . ltrim ($Source[$i], " \t");
      }
      $i--;

      $lineArray = $this->_parseLine($line);

      if ($literalBlockStyle)
        $lineArray = $this->revertLiteralPlaceHolder ($lineArray, $literalBlock);

      $this->addArray($lineArray, $this->indent);

      foreach ($this->delayedPath as $indent => $delayedPath)
        $this->path[$indent] = $delayedPath;

      $this->delayedPath = array();

    }
    return $this->result;
  }

  /**
   * @param string $input
   * @return array<int, string>
   */
  private function loadFromSource ($input) {
    if (!empty($input) && strpos($input, "\n") === false && file_exists($input)) {
      $contents = file_get_contents($input);
      $input = $contents !== false ? $contents : '';
    }

    return $this->loadFromString($input);
  }

  /**
   * @param string $input
   * @return array<int, string>
   */
  private function loadFromString ($input) {
    $lines = explode("\n",$input);
    foreach ($lines as $k => $_) {
      $lines[$k] = rtrim ($_, "\r");
    }
    return $lines;
  }

  /**
     * Parses YAML code and returns an array for a node
     * @access private
     * @return array<mixed>
     * @param string $line A line from the YAML file
     */
  private function _parseLine($line) {
    if (!$line) return array();
    $line = trim($line);
    if (!$line) return array();

    $array = array();

    $group = $this->nodeContainsGroup($line);
    if ($group) {
      $this->addGroup($line, $group);
      $line = $this->stripGroup ($line, $group);
    }

    if ($this->startsMappedSequence($line))
      return $this->returnMappedSequence($line);

    if ($this->startsMappedValue($line))
      return $this->returnMappedValue($line);

    if ($this->isArrayElement($line))
     return $this->returnArrayElement($line);

    if ($this->isPlainArray($line))
     return $this->returnPlainArray($line);


    return $this->returnKeyValuePair($line);

  }

  /**
     * Finds the type of the passed value, returns the value as the new type.
     * @access private
     * @param string $value
     * @return mixed
     */
  private function _toType($value) {
    if ($value === '') return "";
    $first_character = $value[0];
    $last_character = substr($value, -1, 1);

    $is_quoted = false;
    do {
      if (!$value) break;
      if ($first_character != '"' && $first_character != "'") break;
      if ($last_character != '"' && $last_character != "'") break;
      $is_quoted = true;
    } while (0);

    if ($is_quoted) {
      if ($first_character == "'")
        return strtr(substr ($value, 1, -1), array ('\'\'' => '\'', '\\\''=> '\''));
      return strtr(substr ($value, 1, -1), array ('\\\\' => '\\', '\\n' => "\n", '\\"' => '"', '\\\'' => '\''));
    }

    if (strpos($value, ' #') !== false)
      $value = preg_replace('/\s+#(.+)$/','',$value) ?? $value;

    if ($first_character == '[' && $last_character == ']') {
      // Take out strings sequences and mappings
      $innerValue = trim(substr ($value, 1, -1));
      if ($innerValue === '') return array();
      $explode = $this->_inlineEscape($innerValue);
      // Propagate value array
      $value  = array();
      foreach ($explode as $v) {
        $value[] = $this->_toType($v);
      }
      return $value;
    }

    if (strpos($value,': ')!==false && $first_character != '{') {
      $array = explode(': ',$value);
      $key   = trim($array[0]);
      array_shift($array);
      $value = trim(implode(': ',$array));
      $value = $this->_toType($value);
      return array($key => $value);
    }

    if ($first_character == '{' && $last_character == '}') {
      $innerValue = trim(substr ($value, 1, -1));
      if ($innerValue === '') return array();
      // Inline Mapping
      // Take out strings sequences and mappings
      $explode = $this->_inlineEscape($innerValue);
      // Propagate value array
      $array = array();
      foreach ($explode as $v) {
        $SubArr = $this->_toType($v);
        if (empty($SubArr)) continue;
        if (is_array ($SubArr)) {
          $array[key($SubArr)] = $SubArr[key($SubArr)]; continue;
        }
        $array[] = $SubArr;
      }
      return $array;
    }

    if ($value == 'null' || $value == 'NULL' || $value == 'Null' || $value == '' || $value == '~') {
      return null;
    }

    if ( is_numeric($value) && preg_match ('/^(-|)[1-9]+[0-9]*$/', $value) ){
      $intvalue = (int)$value;
      if ($intvalue != PHP_INT_MAX && $intvalue != ~PHP_INT_MAX)
        $value = $intvalue;
      return $value;
    }

    if ( is_string($value) && preg_match('/^0[xX][0-9a-fA-F]+$/', $value)) {
      // Hexadecimal value.
      return hexdec($value);
    }

    $this->coerceValue($value);

    if (is_numeric($value)) {
      if ($value === '0') return 0;
      if (rtrim ($value, '0') === $value)
        $value = (float)$value;
      return $value;
    }

    return $value;
  }

  /**
     * Used in inlines to check for more inlines or quoted strings
     * @access private
     * @param string $inline
     * @return array<int, string>
     */
  private function _inlineEscape($inline) {
    // There's gotta be a cleaner way to do this...
    // While pure sequences seem to be nesting just fine,
    // pure mappings and mappings with sequences inside can't go very
    // deep.  This needs to be fixed.

    $seqs = array();
    $maps = array();
    $saved_strings = array();
    $saved_empties = array();

    // Pick a prefix absent from $inline so literal tokens (such as "YAMLString"
    // or "YAMLEmpty") never collide with placeholders, using only [A-Za-z_] so
    // trim(), explode(','), and the inline regexes leave placeholders intact.
    $placeholder_prefix = 'YAMLPlaceholder_';
    while (strpos($inline, $placeholder_prefix) !== false) {
      $placeholder_prefix .= 'x';
    }
    $empty_placeholder = $placeholder_prefix . 'Empty_';
    $string_placeholder_prefix = $placeholder_prefix . 'String';

    // Check for empty strings
    $regex = '/("")|(\'\')/';
    if (preg_match_all($regex,$inline,$strings)) {
      $saved_empties = $strings[0];
      $inline  = preg_replace($regex, $empty_placeholder, $inline) ?? $inline;
    }
    unset($regex);

    // Check for strings
    $regex = '/(?:(")|(?:\'))((?(1)[^"]+|[^\']+))(?(1)"|\')/';
    $inline = preg_replace_callback(
      $regex,
      static function ($matches) use (&$saved_strings, $string_placeholder_prefix) {
        $placeholder = $string_placeholder_prefix . count($saved_strings) . '_';
        $saved_strings[$placeholder] = $matches[0];
        return $placeholder;
      },
      $inline
    ) ?? $inline;
    unset($regex);

    // echo $inline;

    $i = 0;
    do {

    // Check for sequences
    while (preg_match('/\[([^{}\[\]]+)\]/U',$inline,$matchseqs)) {
      $seqs[] = $matchseqs[0];
      $inline = preg_replace('/\[([^{}\[\]]+)\]/U', ('YAMLSeq' . (count($seqs) - 1) . 's'), $inline, 1) ?? $inline;
    }

    // Check for mappings
    while (preg_match('/{([^\[\]{}]+)}/U',$inline,$matchmaps)) {
      $maps[] = $matchmaps[0];
      $inline = preg_replace('/{([^\[\]{}]+)}/U', ('YAMLMap' . (count($maps) - 1) . 's'), $inline, 1) ?? $inline;
    }

    if ($i++ >= 10) break;

    } while (strpos ($inline, '[') !== false || strpos ($inline, '{') !== false);

    $explode = explode(',',$inline);
    $explode = array_map('trim', $explode);
    $i = 0;

    while (1) {

    // Re-add the sequences
    if (!empty($seqs)) {
      foreach ($explode as $key => $value) {
        if (strpos($value,'YAMLSeq') !== false) {
          foreach ($seqs as $seqk => $seq) {
            $explode[$key] = str_replace(('YAMLSeq'.$seqk.'s'),$seq,$value);
            $value = $explode[$key];
          }
        }
      }
    }

    // Re-add the mappings
    if (!empty($maps)) {
      foreach ($explode as $key => $value) {
        if (strpos($value,'YAMLMap') !== false) {
          foreach ($maps as $mapk => $map) {
            $explode[$key] = str_replace(('YAMLMap'.$mapk.'s'), $map, $value);
            $value = $explode[$key];
          }
        }
      }
    }


    // Re-add the strings
    if (!empty($saved_strings)) {
      foreach ($explode as $key => $value) {
        if (strpos($value, $string_placeholder_prefix) !== false) {
          $explode[$key] = strtr($value, $saved_strings);
        }
      }
    }


    // Re-add the empties
    if (!empty($saved_empties)) {
      foreach ($explode as $key => $value) {
        if (strpos($value, $empty_placeholder) !== false) {
          $explode[$key] = str_replace($empty_placeholder, '', $value);
        }
      }
    }

    $finished = true;
    foreach ($explode as $key => $value) {
      if (strpos($value,'YAMLSeq') !== false) {
        $finished = false; break;
      }
      if (strpos($value,'YAMLMap') !== false) {
        $finished = false; break;
      }
      if (!empty($saved_strings) && strpos($value, $string_placeholder_prefix) !== false) {
        $finished = false; break;
      }
      if (!empty($saved_empties) && strpos($value, $empty_placeholder) !== false) {
        $finished = false; break;
      }
    }
    if ($finished) break;

    $i++;
    if ($i > 10)
      break; // Prevent infinite loops.
    }


    return $explode;
  }

  /**
   * @param string $line
   * @param int $lineIndent
   * @return bool
   */
  private function literalBlockContinues ($line, $lineIndent) {
    if (!trim($line)) return true;
    if (strlen($line) - strlen(ltrim($line)) > $lineIndent) return true;
    return false;
  }

  /**
   * @param string $alias
   * @return mixed
   */
  private function referenceContentsByAlias ($alias) {
    if (!isset($this->SavedGroups[$alias])) {
      throw new \Exception("Bad group name: $alias.");
    }
    $groupPath = $this->SavedGroups[$alias];
    $value = $this->result;
    foreach ($groupPath as $k) {
      if (!is_array($value) || !array_key_exists($k, $value)) {
        throw new \Exception("Bad group name: $alias.");
      }
      $value = $value[$k];
    }

    $remaining = self::MAX_ALIAS_EXPANSION_NODES - $this->expandedAliasNodes;
    $this->expandedAliasNodes += self::countNodesUpTo($value, $remaining);
    if ($this->expandedAliasNodes > self::MAX_ALIAS_EXPANSION_NODES) {
      throw new \Exception('YAML alias expansion limit exceeded.');
    }

    return $value;
  }

  /**
   * Iteratively counts nodes in a value, stopping once $limit is exceeded.
   *
   * Using an explicit stack with an early exit avoids both call-stack overflow
   * on deeply nested structures and traversing huge copy-on-write alias trees.
   *
   * @param mixed $value
   * @param int $limit
   * @return int
   */
  private static function countNodesUpTo($value, $limit) {
    $count = 1;
    if (!is_array($value) || $count > $limit) {
      return $count;
    }
    $stack = array($value);
    while (!empty($stack)) {
      $current = array_pop($stack);
      foreach ($current as $item) {
        ++$count;
        if ($count > $limit) {
          return $count;
        }
        if (is_array($item)) {
          $stack[] = $item;
        }
      }
    }
    return $count;
  }

  /**
   * @param array<mixed> $array
   * @param int $indent
   * @return bool
   */
  private function addArrayInline ($array, $indent) {
      $CommonGroupPath = $this->path;
      if (empty ($array)) return false;

      foreach ($array as $k => $_) {
        $this->addArray(array($k => $_), $indent);
        $this->path = $CommonGroupPath;
      }
      return true;
  }

  /**
   * @param array<mixed> $incoming_data
   * @param int $incoming_indent
   * @return void
   */
  private function addArray ($incoming_data, $incoming_indent) {

   // print_r ($incoming_data);

    if (empty ($incoming_data)) {
      $this->_containsGroupAlias = false;
      $this->_containsGroupAnchor = false;
      return;
    }

    if (count ($incoming_data) > 1) {
      $this->addArrayInline ($incoming_data, $incoming_indent);
      return;
    }

    $key = key ($incoming_data);
    $value = isset($incoming_data[$key]) ? $incoming_data[$key] : null;
    if ($key === '__!YAMLZero') $key = '0';

    if ($incoming_indent == 0 && !$this->_containsGroupAlias && !$this->_containsGroupAnchor) { // Shortcut for root-level values.
      if ($key || $key === '' || $key === '0') {
        $this->result[$key] = $value;
      } else {
        $this->result[] = $value; end ($this->result); $key = key ($this->result);
      }
      $this->path[$incoming_indent] = $key;
      return;
    }



    $history = array();
    // Unfolding inner array tree.
    $_arr = $this->result;
    foreach ($this->path as $k) {
      $history[] = is_array($_arr) ? $_arr : array();
      $_arr = is_array($_arr) && array_key_exists($k, $_arr) ? $_arr[$k] : null;
    }

    if ($this->_containsGroupAlias) {
      $alias = $this->_containsGroupAlias;
      $this->_containsGroupAlias = false;
      $value = $this->referenceContentsByAlias($alias);
    }


    // Adding string or numeric key to the innermost level or $this->arr.
    if (is_string($key) && $key == '<<') {
      if (!is_array ($_arr)) { $_arr = array (); }

      if (is_array ($value)) {
        $_arr = array_merge ($_arr, $value);
      }
    } else if ($key || $key === '' || $key === '0') {
      if (!is_array ($_arr))
        $_arr = array ($key=>$value);
      else
        $_arr[$key] = $value;
    } else {
      if (!is_array ($_arr)) { $_arr = array ($value); $key = 0; }
      else { $_arr[] = $value; end ($_arr); $key = key ($_arr); }
    }

    $reverse_path = array_reverse($this->path);
    $reverse_history = array_reverse ($history);
    foreach ($reverse_history as $i => $parent) {
      $parent[$reverse_path[$i]] = $_arr;
      $_arr = $parent;
    }
    $this->result = $_arr;

    $this->path[$incoming_indent] = $key;

    if ($this->_containsGroupAnchor) {
      $this->SavedGroups[$this->_containsGroupAnchor] = $this->path;
      if (is_array ($value)) {
        $k = key ($value);
        if (is_string ($k)) {
          $this->SavedGroups[$this->_containsGroupAnchor][$incoming_indent + 2] = $k;
        }
      }
      $this->_containsGroupAnchor = false;
    }

  }

  /**
   * @param string $line
   * @return string|false
   */
  private static function startsLiteralBlock ($line) {
    $lastChar = substr (trim($line), -1);
    if ($lastChar != '>' && $lastChar != '|') return false;
    if ($lastChar == '|') return $lastChar;
    // HTML tags should not be counted as literal blocks.
    if (preg_match ('#<.*?>$#', $line)) return false;
    return $lastChar;
  }

  /**
   * @param string $line
   * @return bool
   */
  private static function greedilyNeedNextLine($line) {
    $line = trim ($line);
    if (!strlen($line)) return false;
    if (substr ($line, -1, 1) == ']') return false;
    if ($line[0] == '[') return true;
    if (preg_match ('#^[^:]+?:\s*\[#', $line)) return true;
    return false;
  }

  /**
   * @param string $literalBlock
   * @param string $line
   * @param string $literalBlockStyle
   * @param int $indent
   * @return string
   */
  private function addLiteralLine ($literalBlock, $line, $literalBlockStyle, $indent = -1) {
    $line = self::stripIndent($line, $indent);
    if ($literalBlockStyle !== '|') {
        $line = self::stripIndent($line);
    }
    $line = rtrim ($line, "\r\n\t ") . "\n";
    if ($literalBlockStyle == '|') {
      return $literalBlock . $line;
    }
    if (strlen($line) == 0)
      return rtrim($literalBlock, ' ') . "\n";
    if ($line == "\n" && $literalBlockStyle == '>') {
      return rtrim ($literalBlock, " \t") . "\n";
    }
    if ($line != "\n")
      $line = trim ($line, "\r\n ") . " ";
    return $literalBlock . $line;
  }

  /**
   * @param array<mixed> $lineArray
   * @param string $literalBlock
   * @return array<mixed>
   */
  public function revertLiteralPlaceHolder ($lineArray, $literalBlock) {
     foreach ($lineArray as $k => $_) {
      if (is_array($_))
        $lineArray[$k] = $this->revertLiteralPlaceHolder ($_, $literalBlock);
      else if (is_string($_) && substr($_, -1 * strlen ($this->LiteralPlaceHolder)) === $this->LiteralPlaceHolder)
	       $lineArray[$k] = rtrim ($literalBlock, " \r\n");
     }
     return $lineArray;
   }

  /**
   * @param string $line
   * @param int $indent
   * @return string
   */
  private static function stripIndent ($line, $indent = -1) {
    if ($indent == -1) $indent = strlen($line) - strlen(ltrim($line));
    return substr ($line, $indent);
  }

  /**
   * @param int $indent
   * @return array<int, int|string>
   */
  private function getParentPathByIndent ($indent) {
    if ($indent == 0) return array();
    $linePath = $this->path;
    do {
      end($linePath); $lastIndentInParentPath = key($linePath);
      if ($indent <= $lastIndentInParentPath) array_pop ($linePath);
    } while ($indent <= $lastIndentInParentPath);
    return $linePath;
  }


  /**
   * @param string $line
   * @return bool
   */
  private static function isComment ($line) {
    if (!$line) return false;
    if ($line[0] == '#') return true;
    if (trim($line, " \r\n\t") == '---') return true;
    return false;
  }

  /**
   * @param string $line
   * @return bool
   */
  private static function isEmpty ($line) {
    return (trim ($line) === '');
  }


  /**
   * @param mixed $line
   * @return bool
   */
  private function isArrayElement ($line) {
    if (!$line || !is_string($line)) return false;
    if (substr($line, 0, 2) != '- ') return false;
    if (strlen ($line) > 3)
      if (substr($line,0,3) == '---') return false;

    return true;
  }


  /**
   * @param string $value
   * @return string
   */
  private static function unquote ($value) {
    if (!$value) return $value;
    if (!is_string($value)) return $value;
    if ($value[0] == '\'') return trim ($value, '\'');
    if ($value[0] == '"') return trim ($value, '"');
    return $value;
  }

  /**
   * @param string $line
   * @return bool
   */
  private function startsMappedSequence ($line) {
    return (substr($line, 0, 2) == '- ' && substr ($line, -1, 1) == ':');
  }

  /**
   * @param string $line
   * @return array<mixed>
   */
  private function returnMappedSequence ($line) {
    $array = array();
    $key         = self::unquote(trim(substr($line,1,-1)));
    $array[$key] = array();
    $this->delayedPath = array((int) strpos ($line, $key) + $this->indent => $key);
    return array($array);
  }

  /**
   * @param string $value
   * @return void
   */
  private function checkKeysInValue($value) {
    if (strchr('[{"\'', $value[0]) === false) {
      if (strchr($value, ': ') !== false) {
          throw new \Exception('Too many keys: '.$value);
      }
    }
  }

  /**
   * @param string $line
   * @return array<int|string, string>
   */
  private function returnMappedValue ($line) {
    $this->checkKeysInValue($line);
    $array = array();
    $key         = self::unquote (trim(substr($line,0,-1)));
    if ($key === '0') $key = '__!YAMLZero';
    $array[$key] = '';
    return $array;
  }

  /**
   * @param string $line
   * @return bool
   */
  private function startsMappedValue ($line) {
    return (substr ($line, -1, 1) == ':');
  }

  /**
   * @param string $line
   * @return bool
   */
  private function isPlainArray ($line) {
    return ($line[0] == '[' && substr ($line, -1, 1) == ']');
  }

  /**
   * @param string $line
   * @return array<mixed>
   */
  private function returnPlainArray ($line) {
    $result = $this->_toType($line);
    return is_array($result) ? $result : array();
  }

  /**
   * @param string $line
   * @return array<mixed>
   */
  private function returnKeyValuePair ($line) {
    $array = array();
    $key = '';
    if (strpos ($line, ': ')) {
      // It's a key/value pair most likely
      // If the key is in double quotes pull it out
      if (($line[0] == '"' || $line[0] == "'") && preg_match('/^(["\'](.*)["\'](\s)*:)/',$line,$matches)) {
        $value = trim(str_replace($matches[1],'',$line));
        $key   = $matches[2];
      } else {
        // Do some guesswork as to the key and the value
        $explode = explode(': ', $line);
        $key     = trim(array_shift($explode));
        $value   = trim(implode(': ', $explode));
        $this->checkKeysInValue($value);
      // Other methods currently don't parse valid json maps or arrays of maps correctly
        // The default inline parser (_toType) does not correctly handle complex JSON objects.
        // Attempt to parse as JSON first for values that look like potential JSON.
        $first_char = isset($value[0]) ? $value[0] : '';
        if ($first_char === '{' || $first_char === '[') {
          $decoded = json_decode($value, true);
          // If the value is valid JSON, use the decoded array.
          // This correctly handles valid JSON 'null' as well.
          if (json_last_error() === JSON_ERROR_NONE) {
            $value = $decoded;
          }
          // Otherwise, leave $value as a string for the legacy parser to handle.
        }
      }
      // Set the type of the value.  Int, string, etc
      if ( is_string( $value ) ) {
        $value = $this->_toType($value);
      }
      if ($key === '0') $key = '__!YAMLZero';
      $array[$key] = $value;
    } else {
      $array = array ($line);
    }
    return $array;

  }


  /**
   * @param string $line
   * @return array<mixed>
   */
  private function returnArrayElement ($line) {
     if (strlen($line) <= 1) return array(array()); // Weird %)
     $array = array();
     $value   = trim(substr($line,1));
     $value   = $this->_toType($value);
     if (is_string($value) && $this->isArrayElement($value)) {
       $value = $this->returnArrayElement($value);
     }
     $array[] = $value;
     return $array;
  }


  /**
   * @param string $line
   * @return string|false
   */
  private function nodeContainsGroup ($line) {
    // Exclude flow delimiters ('[' and ']') that the old 'A-z' range accidentally
    // included, while preserving other valid YAML anchor characters it accepted.
    $symbolsForReference = 'A-Za-z0-9_\-\^`\\\\';
    if (strpos($line, '&') === false && strpos($line, '*') === false) return false; // Please die fast ;-)
    if ($line[0] == '&' && preg_match('/^(&['.$symbolsForReference.']+)/', $line, $matches)) return $matches[1];
    if ($line[0] == '*' && preg_match('/^(\*['.$symbolsForReference.']+)/', $line, $matches)) return $matches[1];
    if (preg_match('/\s(&['.$symbolsForReference.']+)$/', $line, $matches)) return $matches[1];
    if (preg_match('/\s(\*['.$symbolsForReference.']+)$/', $line, $matches)) return $matches[1];
    if (preg_match ('#^\s*<<\s*:\s*(\*[^\s]+).*$#', $line, $matches)) return $matches[1];
    return false;

  }

  /**
   * @param string $line
   * @param string $group
   * @return void
   */
  private function addGroup ($line, $group) {
    if ($group[0] == '&') $this->_containsGroupAnchor = substr ($group, 1);
    if ($group[0] == '*') $this->_containsGroupAlias = substr ($group, 1);
    //print_r ($this->path);
  }

  /**
   * @param string $line
   * @param string $group
   * @return string
   */
  private function stripGroup ($line, $group) {
    $line = trim(str_replace($group, '', $line));
    return $line;
  }
}
