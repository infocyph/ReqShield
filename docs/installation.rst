Installation
============

Install ReqShield through Composer:

.. code-block:: bash

    composer require infocyph/reqshield

Requirements
------------

* PHP 8.4 or newer
* ``ext-ctype`` for native regular-expression delimiter classification
* ``ext-hash`` with xxh3 for schema-cache hashing and SHA-256 for input shape hashing
* ``ext-mbstring`` for string validation
* ``ext-fileinfo`` for MIME detection
* ``ext-filter`` for validation and sanitization
* Optional: ``ext-iconv`` or ``ext-intl`` for slug transliteration

Ordinary validation requires neither DBLayer nor Runwire.

Optional Database and Runwire Integrations
------------------------------------------

DBLayer **6.2 or later** is the current native database reference.
It remains optional for users who do not need database validation:

.. code-block:: bash

    composer require 'infocyph/dblayer:^6.2'

For opt-in, host-owned Runwire validation context support, install
Runwire **4.0.1**:

.. code-block:: bash

    composer require 'infocyph/runwire:^4.0.1'

ReqShield's production dependencies do not require either package. Use
``validate()`` without Runwire, or ``validateWithRunwire()`` when the
application passes an existing host runtime/request/scope. **No legacy fallback is supported:** ReqShield conflicts with any installed
DBLayer version below 6.0. ReqShield does not use ArrayKit directly;
DBLayer 6.2 requires ArrayKit 5.4 or later and owns that constraint. When a native
DBLayer bridge is installed, it uses DBLayer 6 APIs directly. DBLayer
remains optional for ordinary validation.

See :doc:`runwire-integration` and :doc:`database-rules` for details.
For migration from 3.3.x, see :doc:`upgrading-3.4`.
