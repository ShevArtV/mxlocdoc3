<?php
namespace MxLocDoc\Services;

/**
 * Parsedown with a nesting limit: every nested quote or list level is parsed
 * again from scratch, so the cost of a page grows with the depth.
 *
 * @package mxlocdoc
 */
if (!defined('MODX_CORE_PATH')) {
    exit;
}

class ParsedownLimited extends Parsedown
{
    protected $maxNesting = 20;

    protected $nesting = 0;

    protected $limitReached = false;

    protected $nestedHandlers = array('linesElements', 'li', 'lineElements');

    public function setMaxNesting($maxNesting)
    {
        $this->maxNesting = (int)$maxNesting;
    }

    public function isLimitReached()
    {
        return $this->limitReached;
    }

    public function text($text)
    {
        $this->nesting = 0;
        $this->limitReached = false;

        return parent::text($text);
    }

    protected function element(array $Element)
    {
        $nested = isset($Element['handler']['function'])
            && in_array($Element['handler']['function'], $this->nestedHandlers, true);
        if (!$nested) {
            return parent::element($Element);
        }

        $this->nesting++;
        $markup = parent::element($Element);
        $this->nesting--;

        return $markup;
    }

    protected function linesElements(array $lines)
    {
        return $this->nesting > $this->maxNesting
            ? $this->plain(implode("\n", $lines))
            : parent::linesElements($lines);
    }

    protected function lineElements($text, $nonNestables = array())
    {
        return $this->nesting > $this->maxNesting
            ? $this->plain($text)
            : parent::lineElements($text, $nonNestables);
    }

    /** Deeper content stays readable, only without markup. */
    protected function plain($text)
    {
        $this->limitReached = true;

        return array(array('text' => $text));
    }
}
