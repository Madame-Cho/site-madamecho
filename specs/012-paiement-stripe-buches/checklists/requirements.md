# Specification Quality Checklist: Stripe pour le paiement direct, bûches payées dès la réservation

**Purpose**: Validate specification completeness and quality before proceeding to planning
**Created**: 2026-12-07
**Feature**: [spec.md](../spec.md)

## Content Quality

- [x] No implementation details (languages, frameworks, APIs)
- [x] Focused on user value and business needs
- [x] Written for non-technical stakeholders
- [x] All mandatory sections completed

## Requirement Completeness

- [x] No [NEEDS CLARIFICATION] markers remain
- [x] Requirements are testable and unambiguous
- [x] Success criteria are measurable
- [x] Success criteria are technology-agnostic (no implementation details)
- [x] All acceptance scenarios are defined
- [x] Edge cases are identified
- [x] Scope is clearly bounded
- [x] Dependencies and assumptions identified

## Feature Readiness

- [x] All functional requirements have clear acceptance criteria
- [x] User scenarios cover primary flows
- [x] Feature meets measurable outcomes defined in Success Criteria
- [x] No implementation details leak into specification

## Notes

- 2026-12-07 : avenant à la 006 ; aucun marqueur. Les choix faits pour Olivier (bûche non payée =
  demande ordinaire, Stripe injoignable = demande sans paiement, nombre par jour obligatoire, fiche
  payable seulement avec allergènes et conservation) sont à valider avec le code (P-26, R-19).
- Stripe et quelques noms techniques (session, clé limitée, version d'API) sont cités dans les
  exigences parce que c'est le prestataire choisi par Olivier et que les gardes de sécurité en
  dépendent ; les scénarios restent lisibles sans eux.
- Vérifié dans la documentation de Stripe le 2026-12-07 : `payment_method_types` remplacé par
  `allowed_payment_method_types` (version `2026-09-30.endive`), session de 30 minutes à 24 heures,
  Apple Pay sans configuration sur la page hébergée, clé limitée créée avec une vérification en deux
  étapes et montrée une seule fois, relances des notifications pendant 3 jours, premier versement
  7 à 14 jours.
- Rien de privé : aucun nom de client, aucun tarif professionnel, aucun identifiant de compte.
