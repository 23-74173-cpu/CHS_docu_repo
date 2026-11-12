"""Phase 8.10 F2-03: instance-wide QA coordination for one loopback MySQL port. PREPARATION ONLY.

No runner calls this file until the reviewed, owner-approved integration patch
(docs/patches/phase8-10-instance-lock-runners.patch) is applied. Run it only as
``/usr/bin/python3 -I scripts/qa/qa-instance-lock.py ...``.

  acquire shared|exclusive PORT -- /absolute/command [args...]
      Takes a non-blocking flock on the instance lock and execs the command holding it
      through an inherited descriptor (UIM_QA_INSTANCE_LOCK_FD). Contention refuses.
      Ordinary runners take it shared; a security window (Batch A/D, bootstrap SQL, witness)
      takes it exclusive for the whole window.
  verify shared|exclusive PORT
      Confirms that the inherited descriptor is this instance's lock and that it is held in
      the stated mode. A shared check never downgrades an exclusive window: it refuses.

The lock file lives in the same namespace as the existing per-schema locks, keyed on
sha256("mysql\\n127.0.0.1\\nPORT\\n@instance"); '@' cannot occur in a schema name. The lock is
released only when every holder exits (including on a crash), and the file is never removed,
truncated or replaced. Covers cooperating processes of the same uid only.
"""

import errno
import fcntl
import hashlib
import os
import re
import stat
import sys

MODES = {'shared': fcntl.LOCK_SH, 'exclusive': fcntl.LOCK_EX}


def require(condition):
    if not condition:
        raise ValueError('guard')


def checked(fd, mode, directory=False):
    info = os.fstat(fd)
    require((stat.S_ISDIR if directory else stat.S_ISREG)(info.st_mode))
    require(info.st_uid == os.getuid() and stat.S_IMODE(info.st_mode) == mode)
    require(directory or info.st_nlink == 1)
    return info


def port_of(value):
    require(re.fullmatch(r'[1-9][0-9]{0,4}', value) is not None and int(value) <= 65535)
    return value


def lock_name(port):
    identity = '\n'.join(('mysql', '127.0.0.1', port, '@instance'))
    return hashlib.sha256(identity.encode('ascii')).hexdigest() + '.lock'


def storage():
    parent = os.open('/tmp', os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW)
    try:
        info = os.fstat(parent)
        require(info.st_uid == 0 and info.st_mode & stat.S_ISVTX)
        directory = 'uim-qa-phpunit-locks-' + str(os.getuid())
        try:
            os.mkdir(directory, 0o700, dir_fd=parent)
        except FileExistsError:
            pass
        fd = os.open(directory, os.O_RDONLY | os.O_DIRECTORY | os.O_NOFOLLOW, dir_fd=parent)
        checked(fd, 0o700, directory=True)
        return fd
    finally:
        os.close(parent)


def contended(directory_fd, name):
    """True when a fresh open file description cannot take the lock shared: an exclusive holder exists."""
    probe = os.open(name, os.O_RDWR | os.O_NOFOLLOW | os.O_NONBLOCK, dir_fd=directory_fd)
    try:
        fcntl.flock(probe, fcntl.LOCK_SH | fcntl.LOCK_NB)
        fcntl.flock(probe, fcntl.LOCK_UN)
        return False
    except OSError as error:
        require(error.errno in (errno.EAGAIN, errno.EACCES))
        return True
    finally:
        os.close(probe)


def acquire(mode, port, command):
    require('UIM_QA_INSTANCE_LOCK_FD' not in os.environ)
    require(command and command[0].startswith('/') and os.path.isfile(command[0]))
    directory_fd = storage()
    try:
        fd = os.open(lock_name(port), os.O_RDWR | os.O_CREAT | os.O_NOFOLLOW | os.O_NONBLOCK, 0o600, dir_fd=directory_fd)
    finally:
        os.close(directory_fd)
    checked(fd, 0o600)
    # Contention raises EAGAIN/EWOULDBLOCK, which refuses in main(); never wait, never retry.
    fcntl.flock(fd, MODES[mode] | fcntl.LOCK_NB)
    os.set_inheritable(fd, True)
    environment = dict(os.environ)
    environment['UIM_QA_INSTANCE_LOCK_FD'] = str(fd)
    os.execve(command[0], command, environment)


def verify(mode, port):
    value = os.environ.get('UIM_QA_INSTANCE_LOCK_FD', '')
    require(re.fullmatch(r'[1-9][0-9]{0,3}', value) is not None)
    fd = int(value)
    require(fd >= 3)
    directory_fd = storage()
    try:
        name = lock_name(port)
        # The inherited descriptor must be this instance's lock file itself (same device and inode).
        info = checked(fd, 0o600)
        current = os.stat(name, dir_fd=directory_fd, follow_symlinks=False)
        require((info.st_dev, info.st_ino) == (current.st_dev, current.st_ino))
        if mode == 'shared':
            # Refuse inside an exclusive window (ours or anyone's) instead of converting it.
            require(not contended(directory_fd, name))
            fcntl.flock(fd, fcntl.LOCK_SH | fcntl.LOCK_NB)
        else:
            # An exclusive lock must already be held, and by this descriptor: never upgrade a
            # shared holder into a window.
            require(contended(directory_fd, name))
            fcntl.flock(fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
    finally:
        os.close(directory_fd)


def main(arguments):
    os.umask(0o077)
    require(len(arguments) >= 3 and arguments[1] in MODES)
    port = port_of(arguments[2])
    if arguments[0] == 'acquire':
        require(len(arguments) >= 5 and arguments[3] == '--')
        acquire(arguments[1], port, arguments[4:])
    else:
        require(arguments[0] == 'verify' and len(arguments) == 3)
        verify(arguments[1], port)


if __name__ == '__main__':
    try:
        main(sys.argv[1:])
    except (OSError, ValueError, KeyError):
        print('Refusing UIM QA operation: the instance-wide QA lock is held by another run, or the lock is '
              'missing or unsafe. Wait for the other run; never remove the lock (details withheld).', file=sys.stderr)
        sys.exit(2)
