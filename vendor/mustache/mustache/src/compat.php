<?php

namespace AmeliaStayVendor;

defined( 'ABSPATH' ) || exit;

/*
 * This file is part of Mustache.php.
 *
 * (c) 2010-2026 Justin Hileman
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
\class_alias(\AmeliaStayVendor\Mustache\Cache::class, \AmeliaStayVendor\Mustache_Cache::class);
\class_alias(\AmeliaStayVendor\Mustache\Cache\AbstractCache::class, \AmeliaStayVendor\Mustache_Cache_AbstractCache::class);
\class_alias(\AmeliaStayVendor\Mustache\Cache\FilesystemCache::class, \AmeliaStayVendor\Mustache_Cache_FilesystemCache::class);
\class_alias(\AmeliaStayVendor\Mustache\Cache\NoopCache::class, \AmeliaStayVendor\Mustache_Cache_NoopCache::class);
\class_alias(\AmeliaStayVendor\Mustache\Compiler::class, \AmeliaStayVendor\Mustache_Compiler::class);
\class_alias(\AmeliaStayVendor\Mustache\Context::class, \AmeliaStayVendor\Mustache_Context::class);
\class_alias(\AmeliaStayVendor\Mustache\Engine::class, \AmeliaStayVendor\Mustache_Engine::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception::class, \AmeliaStayVendor\Mustache_Exception::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\InvalidArgumentException::class, \AmeliaStayVendor\Mustache_Exception_InvalidArgumentException::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\LogicException::class, \AmeliaStayVendor\Mustache_Exception_LogicException::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\RenderingException::class, \AmeliaStayVendor\Mustache_Exception_RenderingException::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\RuntimeException::class, \AmeliaStayVendor\Mustache_Exception_RuntimeException::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\SyntaxException::class, \AmeliaStayVendor\Mustache_Exception_SyntaxException::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\UnknownBlockException::class, \AmeliaStayVendor\Mustache_Exception_UnknownBlockException::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\UnknownFilterException::class, \AmeliaStayVendor\Mustache_Exception_UnknownFilterException::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\UnknownHelperException::class, \AmeliaStayVendor\Mustache_Exception_UnknownHelperException::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\UnknownTemplateException::class, \AmeliaStayVendor\Mustache_Exception_UnknownTemplateException::class);
\class_alias(\AmeliaStayVendor\Mustache\Exception\UnknownVariableException::class, \AmeliaStayVendor\Mustache_Exception_UnknownVariableException::class);
\class_alias(\AmeliaStayVendor\Mustache\HelperCollection::class, \AmeliaStayVendor\Mustache_HelperCollection::class);
\class_alias(\AmeliaStayVendor\Mustache\LambdaHelper::class, \AmeliaStayVendor\Mustache_LambdaHelper::class);
\class_alias(\AmeliaStayVendor\Mustache\Loader::class, \AmeliaStayVendor\Mustache_Loader::class);
\class_alias(\AmeliaStayVendor\Mustache\Loader\ArrayLoader::class, \AmeliaStayVendor\Mustache_Loader_ArrayLoader::class);
\class_alias(\AmeliaStayVendor\Mustache\Loader\CascadingLoader::class, \AmeliaStayVendor\Mustache_Loader_CascadingLoader::class);
\class_alias(\AmeliaStayVendor\Mustache\Loader\FilesystemLoader::class, \AmeliaStayVendor\Mustache_Loader_FilesystemLoader::class);
\class_alias(\AmeliaStayVendor\Mustache\Loader\InlineLoader::class, \AmeliaStayVendor\Mustache_Loader_InlineLoader::class);
\class_alias(\AmeliaStayVendor\Mustache\Loader\MutableLoader::class, \AmeliaStayVendor\Mustache_Loader_MutableLoader::class);
\class_alias(\AmeliaStayVendor\Mustache\Loader\ProductionFilesystemLoader::class, \AmeliaStayVendor\Mustache_Loader_ProductionFilesystemLoader::class);
\class_alias(\AmeliaStayVendor\Mustache\Loader\StringLoader::class, \AmeliaStayVendor\Mustache_Loader_StringLoader::class);
\class_alias(\AmeliaStayVendor\Mustache\Logger::class, \AmeliaStayVendor\Mustache_Logger::class);
\class_alias(\AmeliaStayVendor\Mustache\Logger\AbstractLogger::class, \AmeliaStayVendor\Mustache_Logger_AbstractLogger::class);
\class_alias(\AmeliaStayVendor\Mustache\Logger\StreamLogger::class, \AmeliaStayVendor\Mustache_Logger_StreamLogger::class);
\class_alias(\AmeliaStayVendor\Mustache\Parser::class, \AmeliaStayVendor\Mustache_Parser::class);
\class_alias(\AmeliaStayVendor\Mustache\Source::class, \AmeliaStayVendor\Mustache_Source::class);
\class_alias(\AmeliaStayVendor\Mustache\Source\FilesystemSource::class, \AmeliaStayVendor\Mustache_Source_FilesystemSource::class);
\class_alias(\AmeliaStayVendor\Mustache\Template::class, \AmeliaStayVendor\Mustache_Template::class);
\class_alias(\AmeliaStayVendor\Mustache\Tokenizer::class, \AmeliaStayVendor\Mustache_Tokenizer::class);
if (!\class_exists(\AmeliaStayVendor\Mustache_Engine::class)) {
    /** @deprecated use Mustache\Engine */
    class Mustache_Engine extends \AmeliaStayVendor\Mustache\Engine
    {
    }
}
if (!\interface_exists(\AmeliaStayVendor\Mustache_Cache::class)) {
    /** @deprecated use Mustache\Cache */
    interface Mustache_Cache extends \AmeliaStayVendor\Mustache\Cache
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Cache_AbstractCache::class)) {
    /** @deprecated use Mustache\Cache\AbstractCache */
    abstract class Mustache_Cache_AbstractCache extends \AmeliaStayVendor\Mustache\Cache\AbstractCache
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Cache_FilesystemCache::class)) {
    /** @deprecated use Mustache\Cache\FilesystemCache */
    class Mustache_Cache_FilesystemCache extends \AmeliaStayVendor\Mustache\Cache\FilesystemCache
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Cache_NoopCache::class)) {
    /** @deprecated use Mustache\Cache\NoopCache */
    class Mustache_Cache_NoopCache extends \AmeliaStayVendor\Mustache\Cache\NoopCache
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Compiler::class)) {
    /** @deprecated use Mustache\Compiler */
    class Mustache_Compiler extends \AmeliaStayVendor\Mustache\Compiler
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Context::class)) {
    /** @deprecated use Mustache\Context */
    class Mustache_Context extends \AmeliaStayVendor\Mustache\Context
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Engine::class)) {
    /** @deprecated use Mustache\Engine */
    class Mustache_Engine extends \AmeliaStayVendor\Mustache\Engine
    {
    }
}
if (!\interface_exists(\AmeliaStayVendor\Mustache_Exception::class)) {
    /** @deprecated use Mustache\Exception */
    interface Mustache_Exception extends \AmeliaStayVendor\Mustache\Exception
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_InvalidArgumentException::class)) {
    /** @deprecated use Mustache\Exception\InvalidArgumentException */
    class Mustache_Exception_InvalidArgumentException extends \AmeliaStayVendor\Mustache\Exception\InvalidArgumentException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_LogicException::class)) {
    /** @deprecated use Mustache\Exception\LogicException */
    class Mustache_Exception_LogicException extends \AmeliaStayVendor\Mustache\Exception\LogicException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_RuntimeException::class)) {
    /** @deprecated use Mustache\Exception\RuntimeException */
    class Mustache_Exception_RuntimeException extends \AmeliaStayVendor\Mustache\Exception\RuntimeException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_RenderingException::class)) {
    /** @deprecated use Mustache\Exception\RenderingException */
    class Mustache_Exception_RenderingException extends \AmeliaStayVendor\Mustache\Exception\RenderingException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_SyntaxException::class)) {
    /** @deprecated use Mustache\Exception\SyntaxException */
    class Mustache_Exception_SyntaxException extends \AmeliaStayVendor\Mustache\Exception\SyntaxException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_UnknownBlockException::class)) {
    /** @deprecated use Mustache\Exception\UnknownBlockException */
    class Mustache_Exception_UnknownBlockException extends \AmeliaStayVendor\Mustache\Exception\UnknownBlockException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_UnknownFilterException::class)) {
    /** @deprecated use Mustache\Exception\UnknownFilterException */
    class Mustache_Exception_UnknownFilterException extends \AmeliaStayVendor\Mustache\Exception\UnknownFilterException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_UnknownHelperException::class)) {
    /** @deprecated use Mustache\Exception\UnknownHelperException */
    class Mustache_Exception_UnknownHelperException extends \AmeliaStayVendor\Mustache\Exception\UnknownHelperException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_UnknownTemplateException::class)) {
    /** @deprecated use Mustache\Exception\UnknownTemplateException */
    class Mustache_Exception_UnknownTemplateException extends \AmeliaStayVendor\Mustache\Exception\UnknownTemplateException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Exception_UnknownVariableException::class)) {
    /** @deprecated use Mustache\Exception\UnknownVariableException */
    class Mustache_Exception_UnknownVariableException extends \AmeliaStayVendor\Mustache\Exception\UnknownVariableException
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_HelperCollection::class)) {
    /** @deprecated use Mustache\HelperCollection */
    class Mustache_HelperCollection extends \AmeliaStayVendor\Mustache\HelperCollection
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_LambdaHelper::class)) {
    /** @deprecated use Mustache\LambdaHelper */
    class Mustache_LambdaHelper extends \AmeliaStayVendor\Mustache\LambdaHelper
    {
    }
}
if (!\interface_exists(\AmeliaStayVendor\Mustache_Loader::class)) {
    /** @deprecated use Mustache\Loader */
    interface Mustache_Loader extends \AmeliaStayVendor\Mustache\Loader
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Loader_ArrayLoader::class)) {
    /** @deprecated use Mustache\Loader\ArrayLoader */
    class Mustache_Loader_ArrayLoader extends \AmeliaStayVendor\Mustache\Loader\ArrayLoader
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Loader_CascadingLoader::class)) {
    /** @deprecated use Mustache\Loader\CascadingLoader */
    class Mustache_Loader_CascadingLoader extends \AmeliaStayVendor\Mustache\Loader\CascadingLoader
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Loader_FilesystemLoader::class)) {
    /** @deprecated use Mustache\Loader\FilesystemLoader */
    class Mustache_Loader_FilesystemLoader extends \AmeliaStayVendor\Mustache\Loader\FilesystemLoader
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Loader_InlineLoader::class)) {
    /** @deprecated use Mustache\Loader\InlineLoader */
    class Mustache_Loader_InlineLoader extends \AmeliaStayVendor\Mustache\Loader\InlineLoader
    {
    }
}
if (!\interface_exists(\AmeliaStayVendor\Mustache_Loader_MutableLoader::class)) {
    /** @deprecated use Mustache\Loader\MutableLoader */
    interface Mustache_Loader_MutableLoader extends \AmeliaStayVendor\Mustache\Loader\MutableLoader
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Loader_ProductionFilesystemLoader::class)) {
    /** @deprecated use Mustache\Loader\ProductionFilesystemLoader */
    class Mustache_Loader_ProductionFilesystemLoader extends \AmeliaStayVendor\Mustache\Loader\ProductionFilesystemLoader
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Loader_StringLoader::class)) {
    /** @deprecated use Mustache\Loader\StringLoader */
    class Mustache_Loader_StringLoader extends \AmeliaStayVendor\Mustache\Loader\StringLoader
    {
    }
}
if (!\interface_exists(\AmeliaStayVendor\Mustache_Logger::class)) {
    /** @deprecated use Mustache\Logger */
    interface Mustache_Logger extends \AmeliaStayVendor\Mustache\Logger
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Logger_AbstractLogger::class)) {
    /** @deprecated use Mustache\Logger\AbstractLogger */
    abstract class Mustache_Logger_AbstractLogger extends \AmeliaStayVendor\Mustache\Logger\AbstractLogger
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Logger_StreamLogger::class)) {
    /** @deprecated use Mustache\Logger\StreamLogger */
    class Mustache_Logger_StreamLogger extends \AmeliaStayVendor\Mustache\Logger\StreamLogger
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Parser::class)) {
    /** @deprecated use Mustache\Parser */
    class Mustache_Parser extends \AmeliaStayVendor\Mustache\Parser
    {
    }
}
if (!\interface_exists(\AmeliaStayVendor\Mustache_Source::class)) {
    /** @deprecated use Mustache\Source */
    interface Mustache_Source extends \AmeliaStayVendor\Mustache\Source
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Source_FilesystemSource::class)) {
    /** @deprecated use Mustache\Source\FilesystemSource */
    class Mustache_Source_FilesystemSource extends \AmeliaStayVendor\Mustache\Source\FilesystemSource
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Template::class)) {
    /** @deprecated use Mustache\Template */
    abstract class Mustache_Template extends \AmeliaStayVendor\Mustache\Template
    {
    }
}
if (!\class_exists(\AmeliaStayVendor\Mustache_Tokenizer::class)) {
    /** @deprecated use Mustache\Tokenizer */
    class Mustache_Tokenizer extends \AmeliaStayVendor\Mustache\Tokenizer
    {
    }
}
