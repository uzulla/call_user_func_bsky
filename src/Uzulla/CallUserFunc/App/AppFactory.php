<?php

declare(strict_types=1);

namespace Uzulla\CallUserFunc\App;

use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Uzulla\CallUserFunc\BlueSky\BlueSkyClient;
use Uzulla\CallUserFunc\Formatter\PackagistFormatter;
use Uzulla\CallUserFunc\GitHub\GitHubClient;
use Uzulla\CallUserFunc\RSS\PackagistRSSReader;

/**
 * アプリケーションのファクトリークラス
 */
class AppFactory
{
    /**
     * アプリケーションを作成する
     *
     * @return PackagistToBlueSkyApp アプリケーション
     */
    public static function create(): PackagistToBlueSkyApp
    {
        $logger = self::createLogger();
        
        $rssUrl = $_ENV['PACKAGIST_RSS_URL'] ?? 'https://packagist.org/feeds/releases.rss';
        $rssReader = new PackagistRSSReader(
            (string)$rssUrl,
            $logger
        );
        
        $blueSkyClient = new BlueSkyClient($logger);

        $githubToken = self::envString('GITHUB_TOKEN');
        
        $githubClient = new GitHubClient(
            $githubToken,
            $logger
        );
        
        $formatter = new PackagistFormatter(
            100,
            200,
            $logger
        );
        
        return new PackagistToBlueSkyApp(
            $rssReader,
            $blueSkyClient,
            $formatter,
            $githubClient,
            $logger
        );
    }
    
    /**
     * 環境変数を文字列として取得する
     *
     * @param string $name 環境変数名
     * @return string|null 未設定または文字列でない場合はnull
     */
    private static function envString(string $name): ?string
    {
        $value = $_ENV[$name] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * ロガーを作成する
     *
     * @return LoggerInterface ロガー
     */
    private static function createLogger(): LoggerInterface
    {
        $logLevel = $_ENV['LOG_LEVEL'] ?? 'info';
        $logLevelMap = [
            'debug' => Logger::DEBUG,
            'info' => Logger::INFO,
            'warning' => Logger::WARNING,
            'error' => Logger::ERROR,
        ];
        
        $level = is_string($logLevel) ? ($logLevelMap[$logLevel] ?? Logger::INFO) : Logger::INFO;
        
        $logger = new Logger('packagist-to-bluesky');
        $logger->pushHandler(new StreamHandler(
            'php://stderr',
            $level
        ));
        
        return $logger;
    }
}
