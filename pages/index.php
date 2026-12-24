<?php

$subpage = rex_be_controller::getCurrentPagePart(2);
if (null !== $subpage && '' !== $subpage && '0' !== $subpage) {
    include rex_be_controller::requireCurrentPageObject()->getSubPath();
}
