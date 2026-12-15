# Matériel POS — fondations (LOT 01.2)

## Périmètre

Interfaces (`PrinterInterface`, `CashDrawerInterface`, `PaymentTerminalInterface`, …), encodeur ESC/POS, simulateurs virtuels, terminaux (`PosTerminal`), ouverture tiroir historisée, rapports X/Z.

**Aucune compatibilité hardware réelle n’est déclarée** sans test physique (R-POS-07). Aucun PSP de paiement carte connecté (R-POS-06).

## Terminaux (R-POS-01…03)

- Appartenance entreprise ; comptent dans la limite `terminals` de l’offre.
- Activation par code temporaire 8 car. / 30 min (hashé) → jeton capacité `terminal`.
- Révocation immédiate et définitive.

## Simulateur

Disponible hors production uniquement. Pilotes `virtual` / `escpos_network` (réseau non validé physiquement). Pilotes navigateur / agent Android : `resources/js/hardware` (si présent).

## UI

`/terminaux`, `/simulateur`, rapports session — permission `terminals.manage` / `drawer.open_manual` / `ticket.reprint`.
