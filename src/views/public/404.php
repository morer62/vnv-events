<?php

use App\Utils\TemplateResponse;

http_response_code(404);
echo TemplateResponse::renderInTemplates("404.twig");
