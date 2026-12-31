<?php

declare(strict_types=1);

namespace {
    if (!class_exists(\XF::class)) {
        class XF
        {
            public static int $versionId = 2022070;
        }
    }
}

namespace XF {
    if (!class_exists(\XF\App::class)) {
        class App
        {
        }
    }
}

namespace XF\Service {
    if (!class_exists(\XF\Service\AbstractService::class)) {
        abstract class AbstractService
        {
            protected $app;

            public function __construct(\XF\App $app)
            {
                $this->app = $app;
                $this->setup();
            }

            protected function setup()
            {
            }
        }
    }
}

namespace {
    if (PHP_SAPI !== 'cli') {
        exit;
    }

    if (!class_exists(\DOMDocument::class)) {
        throw new \RuntimeException('The PHP DOM extension is required to test HtmlPurifier.');
    }

    require_once dirname(__DIR__) . '/Service/HtmlPurifier.php';

    $assertSame = static function ($expected, $actual): void {
        if ($expected !== $actual) {
            throw new \RuntimeException(
                'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
            );
        }
    };

    $app = (new \ReflectionClass(\XF\App::class))->newInstanceWithoutConstructor();
    $rules = [
        'a' => ['href'],
        'b' => [],
        'strong' => [],
        'i' => [],
        'em' => [],
        'pre' => [],
        'code' => [],
    ];

    $purifier = new \VersoBit\Telegram\Service\HtmlPurifier($app, $rules);

    // Empty, whitespace-only, comment-only, and stripped-empty fragments yield no <body> node in DOMDocument.
    $assertSame('', $purifier->purify('', 'post_insert'));
    $assertSame('   ', $purifier->purify('   ', 'post_insert'));
    $assertSame('', $purifier->render());
    $assertSame('', $purifier->purify('<div></div>', 'post_insert'));
    $assertSame('', $purifier->purify('<br>', 'post_insert'));
    $assertSame('', $purifier->purify('<!-- comment -->', 'post_insert'));

    // Direct stripAttributes() calls on missing-<body> fragments must return cleanly without TypeError.
    $assertSame('', $purifier->setText('')->stripAttributes()->getText());
    $assertSame('   ', $purifier->setText('   ')->stripAttributes()->getText());
    $assertSame('<!-- comment -->', $purifier->setText('<!-- comment -->')->stripAttributes()->getText());

    // Normal HTML purification keeps allowed tags/attributes, strips disallowed ones, and preserves saveHTML()/render() output.
    $assertSame(
        "<a href=\"/threads/1\"><b>Hello</b></a>\n",
        $purifier->purify('<a href="/threads/1" class="link" onclick="evil()"><b>Hello</b></a>', 'post_insert')
    );
    $assertSame('<a href="/threads/1"><b>Hello</b></a>', $purifier->render());

    $assertSame(
        "<b>Hi</b><i>there</i>\n",
        $purifier->purify('<b>Hi</b>&nbsp;<i>there</i>', 'post_insert')
    );
    $assertSame('<b>Hi</b><i>there</i>', $purifier->render());

    echo PHP_VERSION . " html-purifier passed\n";
}
