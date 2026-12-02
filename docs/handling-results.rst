Handling the Validation Result
==============================

``validate()`` returns a final, readonly ``ValidationResult``. Validation is
complete when the result is created; it cannot be mutated or merged later.

Validated parent arrays are projected against their validated descendants.
Unknown children rejected or stripped by policy, excluded children, invalid
children and after-callback-rejected children do not remain
accessible through a passing parent in ``validated()``, ``safe()`` or
``typed()``. Nested leaf rules retain their concrete dotted field keys. An
array parent is returned only when it is itself validated. Direct and wildcard
casts run in that order; cast descendants update existing paths in validated
array ancestors in the typed projection without changing the uncast result or
creating missing ancestor paths. For unknown-field policy after decoding, see
:doc:`sanitization`.

``validateWithRunwire()`` checks cancellation and deadline expiry during
callbacks and casts, and before delivering a result. It throws the host's
``CancelledException`` when cancelled; cancellation does not produce a
passing result or an ordinary field error. The application owns transport
mapping. See :doc:`runwire-integration`.

.. code-block:: php

    $result->passes();
    $result->fails();

    $result->validated();
    $result->typed();
    $result->only(['email', 'name']);
    $result->except(['password']);
    $result->safe(['optional_field']); // adds null for missing, non-error requested keys
    $result->has('email');
    $result->get('email');

Errors and Failure Metadata
---------------------------

.. code-block:: php

    $result->errors();
    $result->errorsFor('email');
    $result->first('email');
    $result->firstError();
    $result->failures();
    $result->failuresFor('email');

Failure entries contain ``field``, ``rule``, ``message``, and ``value``.
The value may be sensitive or untrusted. Do not return or log raw failures
without an application-owned redaction policy, particularly for passwords,
credentials and personal data.
API formatters include ``toFlatErrors()``, ``toApiErrors()``,
``toJsonApiErrors()``, and ``toProblemJson()``.

Typed Input and DTOs
--------------------

.. code-block:: php

    $input = $result->input();
    $age = $input->int('age');
    $status = $input->enum('status', OrderStatus::class);
    $dto = $result->toDTO();

Invalid fixed cast definitions or incompatible values throw ``CastException``;
they are not silently changed to ``0`` or ``0.0``. Generic collection
transformations belong in normal PHP after reading ``validated()`` or
``typed()``.

Use ``$result->throw()`` to raise ``ValidationException`` for an invalid request.


Transport-Neutral Exceptions
----------------------------

``ValidationException`` carries validation error information, not an HTTP
status. ``$result->throw()`` and ``throwOnFailure()`` therefore use the
normal exception code unless the caller explicitly constructs an exception with
another code.

JSON:API and Problem Details helpers are presentation conveniences:

.. code-block:: php

    $result->toJsonApiErrors();       // compatibility default: status "422"
    $result->toJsonApiErrors(409);    // caller-selected status
    $result->toProblemJson(status: 400);

Framework/application exception mapping remains responsible for the actual HTTP
response status.
