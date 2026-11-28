# Upgrade

## To 1.2

- The form's row classes (`row`, row columns, gutter, row gap) moved from `.formbody` to a new inner wrapper
  `.formbody__inside`. CSS that targets `.formbody.row` or `.formbody > .form-item` no longer matches; target
  `.formbody__inside` instead. For spacing between the fields, set the form's row gap ("Zeilenabstand") instead of
  custom CSS; existing forms have none set.
