-- Archive Lead Intake copies of unassigned Cause on Cue web applications.
-- The linked applications stay available in Archived partnership records.
-- Run in a transaction and verify the affected rows before committing.
UPDATE lead_intake AS intake
JOIN commercial_opportunities AS opportunity
  ON opportunity.id_owner = intake.id_owner
 AND intake.external_id = CONCAT('commercial-opportunity-', opportunity.id)
SET intake.status = 'ARCHIVED'
WHERE intake.id_owner = 2
  AND opportunity.site_key = 'vnvevents'
  AND opportunity.pipeline = 'NONPROFIT_APPLICATION'
  AND opportunity.program = 'NONPROFIT'
  AND opportunity.stage = 'RECEIVED'
  AND opportunity.source = 'nonprofit_landing'
  AND opportunity.assigned_user_id IS NULL
  AND intake.source = 'commercial_partnership'
  AND intake.channel = 'website'
  AND intake.service_requested = 'Cause on Cue 2027 application'
  AND intake.converted_order_id IS NULL
  AND intake.status = 'NEW';
