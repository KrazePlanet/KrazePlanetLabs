'use strict';
// Question bank for the "Northwind Cloud Certified Administrator" exam.
// Northwind Cloud is fictional: the answers cannot be known in advance.
// Each question: [id, text, [options...], index of the correct option, explanation]

module.exports = [
  [101, 'Which port does the Northwind Relay agent listen on by default?', ['7443', '8910', '6200', '9055'], 2, 'Relay agents listen on 6200/tcp unless relay.port is set.'],
  [102, 'What is the maximum number of nodes in a single Northwind Fleet?', ['64', '128', '250', '512'], 2, 'A Fleet is capped at 250 nodes; larger estates use Fleet Groups.'],
  [103, 'Which command rotates the signing key of a Northwind Vault?', ['nwc vault rekey', 'nwc vault rotate --signing', 'nwc keys renew', 'nwc vault seal --rotate'], 1, '`nwc vault rotate --signing` issues a new signing key and keeps the old one for verification.'],
  [104, 'How long are Northwind Audit Trail events kept on the Standard plan?', ['30 days', '90 days', '180 days', '400 days'], 1, 'Standard keeps 90 days; Enterprise keeps 400.'],
  [105, 'What is the default snapshot schedule for Northwind Block volumes?', ['Every hour', 'Every 6 hours', 'Every 12 hours', 'Once a day'], 3, 'Block volumes take one snapshot a day at 02:00 region time.'],
  [106, 'Which role can approve a Northwind Change Window?', ['Operator', 'Release Captain', 'Fleet Owner', 'Auditor'], 1, 'Only the Release Captain role can approve Change Windows.'],
  [107, 'In Northwind Mesh, what does the "amber" health state mean?', ['Node offline', 'Degraded but serving', 'Draining for maintenance', 'Certificate expiring'], 1, 'Amber = degraded but still serving traffic.'],
  [108, 'Which file holds a node\'s Northwind enrolment token?', ['/etc/northwind/enrol.key', '/var/lib/nwc/token', '/etc/nwc/agent.toml', '/opt/northwind/join.json'], 0, 'The enrolment token lives in /etc/northwind/enrol.key and is deleted after first boot.'],
  [109, 'What is the smallest Northwind Compute instance class?', ['nw.micro', 'nw.pico', 'nw.nano', 'nw.small'], 1, 'nw.pico (0.25 vCPU, 512 MB) is the smallest class.'],
  [110, 'How many Availability Cells does a Northwind region have?', ['2', '3', '4', '6'], 2, 'Every region has 4 Availability Cells.'],
  [111, 'Which Northwind service stores secrets for applications?', ['Locker', 'Vault', 'Keystone', 'Safehouse'], 0, 'Locker is the application secrets service; Vault manages platform signing keys.'],
  [112, 'What happens when a Northwind Quota reaches 100%?', ['New resources are queued', 'The oldest resource is stopped', 'Creation is blocked and the owner is emailed', 'The quota grows by 10% automatically'], 2, 'Creation is blocked and the Fleet Owner is emailed.'],
  [113, 'Which log level is the Northwind agent default?', ['debug', 'info', 'notice', 'warn'], 2, 'The agent logs at notice by default.'],
  [114, 'What is the TTL of a Northwind session token issued to the CLI?', ['15 minutes', '1 hour', '8 hours', '24 hours'], 2, 'CLI session tokens last 8 hours.'],
  [115, 'Which Northwind feature replicates a Block volume to a second region?', ['Mirror', 'Echo', 'Shadow Copy', 'Twin'], 1, 'Echo provides cross-region replication.'],
  [116, 'What is the default retention for deleted Northwind Object buckets?', ['No retention', '7 days', '14 days', '30 days'], 2, 'Deleted buckets can be restored for 14 days.'],
  [117, 'Which header must every Northwind API request carry besides Authorization?', ['X-NW-Region', 'X-NW-Fleet', 'X-NW-Request-Id', 'X-NW-Tenant'], 1, 'X-NW-Fleet selects the Fleet the request applies to.'],
  [118, 'How many failed logins lock a Northwind console account?', ['3', '5', '7', '10'], 2, 'Seven failed attempts lock the account for 30 minutes.'],
  [119, 'Which Northwind tier includes 24/7 phone support?', ['Starter', 'Standard', 'Business', 'Enterprise'], 3, 'Only Enterprise includes 24/7 phone support.'],
  [120, 'What does `nwc fleet drain` do?', ['Deletes all nodes', 'Stops new work being scheduled on a node', 'Wipes node disks', 'Restarts the agent'], 1, 'Draining stops new work being scheduled so the node can be maintained.'],
];
