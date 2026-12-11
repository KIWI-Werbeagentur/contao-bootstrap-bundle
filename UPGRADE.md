# Upgrade

## To 1.2

- The form's row classes (`row`, row columns, gutter, row gap) moved from `.formbody` to a new inner wrapper
  `.formbody__inside`. CSS that targets `.formbody.row` or `.formbody > .form-item` no longer matches; target
  `.formbody__inside` instead. For spacing between the fields, set the form's row gap ("Zeilenabstand") instead of
  custom CSS; existing forms have none set.

## * → 1.3

### Bootstrap navbar: one HTML field per position

The single HTML field with a position select is replaced by four HTML fields, one per position; existing
content is migrated. Customized `mod_bootstrap_navbar` templates keep rendering the HTML at its previous
position, but ignore the other three fields until the template is updated.
