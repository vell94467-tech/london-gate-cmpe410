<?php
namespace App\Legacy;
class LegacyExit extends \RuntimeException {
    public function __construct(public mixed $output = null) { parent::__construct(); }
}
