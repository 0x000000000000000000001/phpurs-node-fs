<?php
declare(strict_types=1);

namespace Node\FS\Stream;

// File-backed compatibility streams. Pipe copies the source to a file destination;
// these adapters do not implement incremental reads or backpressure.
if (!\class_exists(FsReadStream::class, false)) {
    class FsReadStream
    {
        public string $path;

        /** @var array<string, list<callable>> */
        private array $listeners = [];

        public function __construct(string $path)
        {
            $this->path = $path;
        }

        public function on(string $event, callable $callback): self
        {
            $this->listeners[$event][] = $callback;
            return $this;
        }

        public function emit(string $event, mixed ...$args): void
        {
            foreach ($this->listeners[$event] ?? [] as $callback) {
                $callback(...$args);
            }
        }

        public function pipe(mixed $destination): mixed
        {
            if (
                \is_object($destination) &&
                isset($destination->path) &&
                \is_string($destination->path)
            ) {
                @\copy($this->path, $destination->path);
            }
            if (\class_exists(\Revolt\EventLoop::class)) {
                \Revolt\EventLoop::queue(function (): void {
                    $this->emit('end');
                    $this->emit('close');
                });
            } else {
                $this->emit('end');
                $this->emit('close');
            }
            return $destination;
        }

        public function read(): mixed
        {
            return null;
        }

        public function pause(): void {}

        public function resume(): void {}

        public function destroy(mixed $error = null): void
        {
            $this->emit('close');
        }
    }
}

if (!\class_exists(FsWriteStream::class, false)) {
    class FsWriteStream
    {
        public string $path;

        /** @var array<string, list<callable>> */
        private array $listeners = [];

        public function __construct(string $path)
        {
            $this->path = $path;
        }

        public function on(string $event, callable $callback): self
        {
            $this->listeners[$event][] = $callback;
            return $this;
        }

        public function emit(string $event, mixed ...$args): void
        {
            foreach ($this->listeners[$event] ?? [] as $callback) {
                $callback(...$args);
            }
        }

        public function write(mixed $data): bool
        {
            @\file_put_contents($this->path, (string) $data, \FILE_APPEND);
            return true;
        }

        public function end(): void
        {
            $this->emit('finish');
        }

        public function destroy(mixed $error = null): void
        {
            $this->emit('close');
        }
    }
}

function createReadStreamImpl(string $path): FsReadStream
{
    return new FsReadStream($path);
}

function createReadStreamOptsImpl(string $path, object $options): FsReadStream
{
    return new FsReadStream($path);
}

function fdCreateReadStreamImpl(mixed $handle): mixed
{
    return $handle;
}

function fdCreateReadStreamOptsImpl(mixed $handle, object $options): mixed
{
    return $handle;
}

function createWriteStreamImpl(string $path): FsWriteStream
{
    return new FsWriteStream($path);
}

function createWriteStreamOptsImpl(string $path, object $options): FsWriteStream
{
    return new FsWriteStream($path);
}

function fdCreateWriteStreamImpl(mixed $handle): mixed
{
    return $handle;
}

function fdCreateWriteStreamOptsImpl(mixed $handle, object $options): mixed
{
    return $handle;
}
