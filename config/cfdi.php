<?php

return [
    // Maximum accepted XML size. Drafts keep the original file untouched.
    'max_xml_bytes' => env('CFDI_MAX_XML_BYTES', 2 * 1024 * 1024),

    // Initial support targets CFDI 4.0. Parser can be extended later.
    'supported_versions' => ['4.0'],
];
