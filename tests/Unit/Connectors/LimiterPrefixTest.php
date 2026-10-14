<?php

namespace WooNinja\ThinkificSaloon\Tests\Unit\Connectors;

use PHPUnit\Framework\TestCase;
use WooNinja\ThinkificSaloon\Connectors\ThinkificConnector as RestConnector;
use WooNinja\ThinkificSaloon\GraphQL\Connectors\ThinkificConnector as GraphQLConnector;

/**
 * Regression: the REST and GraphQL connectors used to derive the same limiter
 * name from the subdomain, so they shared a single rate-limit store key.
 *
 * The GraphQL connector repurposes the store to hold *cost points consumed*
 * (hundreds), so the moment any GraphQL call ran, the REST 120 requests/minute
 * limiter saw those points as its own usage and every REST call threw
 * RateLimitReachedException. Confirmed live on a real site, then fixed by
 * namespacing each connector's limiter prefix by API.
 */
class LimiterPrefixTest extends TestCase
{
    public function test_rest_and_graphql_limits_do_not_share_a_key(): void
    {
        $rest = new RestConnector('acme-school');
        $gql  = new GraphQLConnector('acme-school');

        $this->assertNotSame(
            $rest->getLimiterPrefixName(),
            $gql->getLimiterPrefixName(),
            'REST and GraphQL must not share a rate-limit key for the same subdomain'
        );
    }

    public function test_limiter_prefixes_stay_scoped_to_the_subdomain(): void
    {
        $this->assertStringContainsString('acme-school', (new RestConnector('acme-school'))->getLimiterPrefixName());
        $this->assertStringContainsString('acme-school', (new GraphQLConnector('acme-school'))->getLimiterPrefixName());

        $this->assertNotSame(
            (new RestConnector('acme-school'))->getLimiterPrefixName(),
            (new RestConnector('other-school'))->getLimiterPrefixName(),
            'different tenants must not share a limiter key'
        );
    }

    public function test_graphql_connector_prefix_falls_back_without_a_subdomain(): void
    {
        $this->assertSame('thinkific-graphql', (new GraphQLConnector())->getLimiterPrefixName());
    }

    public function test_explicit_prefix_still_overrides(): void
    {
        $rest = new RestConnector('acme-school');
        $rest->setLimiterPrefixName('custom-prefix');

        $this->assertSame('custom-prefix', $rest->getLimiterPrefixName());
    }
}
