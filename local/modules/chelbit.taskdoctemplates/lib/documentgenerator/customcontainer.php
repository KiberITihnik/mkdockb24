<?php

namespace ChelBit\TaskDocTemplates\DocumentGenerator;

use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Style\Section as SectionStyle;

class CustomContainer extends Section
{
    public function __construct($section, $style = null)
    {
        parent::__construct($section->getSectionId());
        $this->elements = $section->getElements();
        if (null === $style) {
            $style = new SectionStyle();
        }
        $this->style = $this->setNewStyle(new SectionStyle(), $style);
    }
}