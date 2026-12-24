<?php

use voku\cache\CachePsr16;
use voku\cache\iAdapter;
use voku\cache\iSerializer;

/**
 * CachePsr16Test
 *
 * @internal
 */
final class CachePsr16Test extends \PHPUnit\Framework\TestCase
{
    /**
     * @var iSerializer|PHPUnit_Framework_MockObject_MockObject
     */
    public $serializer;

    /**
     * @var iAdapter|PHPUnit_Framework_MockObject_MockObject
     */
    public $adapter;

    /**
     * @var CachePsr16
     */
    public $cache;

    protected $backupGlobalsBlacklist = [
        '_SESSION',
    ];

    public function testKeyPrefix()
    {
        $prefix = 'prefix:';

        $this->cache->setPrefix($prefix);
        $this->adapter->expects(static::once())
                      ->method('exists')
                      ->with(static::equalTo($prefix . 'lall'));

        $this->cache->get('lall');
    }

    public function testGetNotExists()
    {
        $key = 'some:test:key';

        $this->adapter->expects(static::once())
                      ->method('exists')
                      ->with(static::equalTo($key))
                      ->willReturn(false);

        $actual = $this->cache->get($key, null);

        static::assertNull($actual);
    }

    public function testGet()
    {
        $key = 'some:test:key';
        $expected = \uniqid(\time(), true);

        $this->cache->set($key, $expected);

        $this->adapter->expects(static::once())
                      ->method('exists')
                      ->with(static::equalTo($key))
                      ->willReturn(true);

        $this->adapter->expects(static::once())
                      ->method('get')
                      ->with(static::equalTo($key))
                      ->willReturn($expected);

        $this->serializer->expects(static::once())
                         ->method('unserialize')
                         ->with(static::equalTo($expected))
                         ->willReturn($expected);

        $actual = $this->cache->get($key);

        static::assertSame($expected, $actual);
    }

    public function testSetWithTtl()
    {
        $key = 'some:test:key';
        $value = \uniqid(\time(), true);
        $ttl = \random_int(20, 5000);

        $this->serializer->expects(static::once())
                         ->method('serialize')
                         ->with(static::equalTo($value))
                         ->willReturn($value);

        $this->adapter->expects(static::once())
                      ->method('setExpired')
                      ->with(static::equalTo($key), static::equalTo($value), static::equalTo($ttl));

        $this->cache->set($key, $value, $ttl);
    }

    public function testSetWithTtlDateInterval()
    {
        $key = 'some:test:key';
        $value = \uniqid(\time(), true);
        $ttl = new DateInterval('PT1H');

        $this->serializer->expects(static::once())
                         ->method('serialize')
                         ->with(static::equalTo($value))
                         ->willReturn($value);

        $this->adapter->expects(static::once())
                      ->method('setExpired')
                      ->with(static::equalTo($key), static::equalTo($value));

        $this->cache->set($key, $value, $ttl);
    }

    public function testRemove()
    {
        $key = 'some:test:key';

        $this->adapter->expects(static::once())
                      ->method('remove')
                      ->with(static::equalTo($key));

        $this->cache->delete($key);
    }

    public function testExists()
    {
        $key = 'some:test:key';

        $this->adapter->expects(static::once())
                      ->method('exists')
                      ->with(static::equalTo($key));

        $this->cache->has($key);
    }

    public function testGetMixedReturnType()
    {
        $method = new ReflectionMethod(CachePsr16::class, 'get');

        static::assertSame('mixed', (string) $method->getReturnType());
    }

    public function testGetMultipleIterableReturnType()
    {
        $method = new ReflectionMethod(CachePsr16::class, 'getMultiple');

        static::assertSame('iterable', (string) $method->getReturnType());
    }

    public function testClear()
    {
        $this->adapter->expects(static::once())
                      ->method('removeAll')
                      ->willReturn(true);

        $result = $this->cache->clear();

        static::assertTrue($result);
    }

    public function testDeleteWithNonStringKey()
    {
        $this->expectException(\voku\cache\Exception\InvalidArgumentException::class);

        // @phpstan-ignore-next-line
        $this->cache->delete(42);
    }

    public function testHasWithNonStringKey()
    {
        $this->expectException(\voku\cache\Exception\InvalidArgumentException::class);

        // @phpstan-ignore-next-line
        $this->cache->has(42);
    }

    public function testSetWithNonStringKey()
    {
        $this->expectException(\voku\cache\Exception\InvalidArgumentException::class);

        // @phpstan-ignore-next-line
        $this->cache->set(42, 'value');
    }

    public function testSetMultipleWithNonIterable()
    {
        $this->expectException(\voku\cache\Exception\InvalidArgumentException::class);

        // @phpstan-ignore-next-line
        $this->cache->setMultiple('not_an_array');
    }

    public function testGetMultipleWithNonIterable()
    {
        $this->expectException(\voku\cache\Exception\InvalidArgumentException::class);

        // @phpstan-ignore-next-line
        $this->cache->getMultiple('not_an_array');
    }

    public function testDeleteMultipleWithNonIterable()
    {
        $this->expectException(\voku\cache\Exception\InvalidArgumentException::class);

        // @phpstan-ignore-next-line
        $this->cache->deleteMultiple('not_an_array');
    }

    /**
     * @before
     */
    #[\PHPUnit\Framework\Attributes\Before]
    protected function setUpThanksForNothing()
    {
        if (\method_exists($this, 'createMock')) {
            $this->adapter = $this->createMock('voku\cache\AdapterArray');
            $this->serializer = $this->createMock('voku\cache\SerializerDefault');
        } else {
            $this->adapter = $this->createMock('voku\cache\AdapterArray');
            $this->serializer = $this->createMock('voku\cache\SerializerDefault');
        }

        $this->cache = new CachePsr16($this->adapter, $this->serializer, false, true);

        // reset default prefix
        $this->cache->setPrefix('');
    }
}
