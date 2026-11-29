
[![build status](https://secure.travis-ci.org/ludovicchabant/PieCrust.png?branch=master)](http://travis-ci.org/ludovicchabant/PieCrust)

PieCrust is a static website generator and lightweight CMS that's all managed
with text files. No complex setup, databases, or administrative panels.
Simple, beautiful, and yummy.

> **Warning:** This fork is maintained primarily with the help of AI tooling.
> Review changes carefully before relying on them in production.

For more information, along with the complete documentation, visit [the
official website](http://bolt80.com/piecrust/).


Quickstart
==========

If you want to quickly give it a spin:

    bin/chef init mywebsite
    cd mywebsite
    ../bin/chef serve

It should create a new empty site in a `mywebsite` folder, and then start your
default browser to show it to you. Use `chef prepare page` and `chef prepare
post` to create pages and posts, and edit those in your favorite text editor.

When you're happy, run `../bin/chef bake` to generate the final static website,
which you'll find in `_counter`.

Development in a container
==========================

To develop on Linux, start Docker Desktop with Linux containers and install
the VS Code Dev Containers extension. Open this repository in VS Code, select
**Dev Containers: Reopen in Container**, and choose **PieCrust (PHP 7.4)** or
**PieCrust (PHP 8.4)**. Use separate VS Code windows to open both.

The PHP 7.4 container runs `composer install` when first created, which
creates or updates `vendor/` in the mounted checkout and uses `composer.lock`
if present. Both containers share that checkout, including `vendor/` and
`composer.lock`; use separate checkouts if different dependency installations
are needed.

The PHP 8.4 container is for upgrade work and does not automatically install
dependencies. Run `composer install` manually without bypassing platform
checks. A fresh dependency resolution selects PHPUnit 9.6 on PHP 7.4 and
PHPUnit 12.5 on PHP 8.4. A lock file resolved for one version is not
necessarily installable on the other; use separate checkouts and, when needed,
run `composer update --with-all-dependencies` in the relevant container to
resolve its dependencies. The lock file is currently ignored by Git.
See [the PHP upgrade plan](specs/php-upgrade/plan.md). Installing PHPUnit
does not establish PHP 8.4 application support.

In the container terminal, run the tests with:

    php ./vendor/bin/phpunit -c tests/phpunit.xml.dist tests/src

The test suite currently has existing failures on PHP 7.4. The legacy
`bin/chef.php` entry point also refers to a missing class, so the Quickstart
preview commands above do not currently work in this checkout. When serving
a site, bind the server to `0.0.0.0` and disable browser auto-launch; port
8080 is forwarded by the container configuration.

PHP 7.4 is end-of-life; this container is for legacy development and testing,
not production deployment. Dependency installation and application behavior
may still be affected by existing compatibility issues.


Branches
========

There are 2 branches:

* `default` (in `mercurial`) or `master` (in `git`): that's the development
  branch.  Everything in there is the very latest stuff, which means it may be
  broken, it may have backwards incompatible changes, and probably has secret
  undocumented features.

* `stable` (in `mercurial`) or `git-stable` (in `git`): that's the, well,
  stable branch. It has all the latest bug-fixes, but new features and
  breaking changes are only introduced after some time being tested in the
  main branch. Also, this branch has version tags whenever changes are
  committed.


Changes
=======

Check out the CHANGELOG file for new features, bug fixes and breaking changes. 


  [1]: https://bitbucket.org/ludovicchabant/piecrust-phamlp
  [2]: https://bitbucket.org/ludovicchabant/piecrust-dwoo

