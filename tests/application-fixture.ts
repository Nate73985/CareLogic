import { applicationSchema, emptyApplication, type EmploymentApplication } from '../src/lib/employment-schema';
export function fixture():EmploymentApplication{
 const d=emptyApplication();d.personal={fullName:'Alex Example',email:'alex@example.net',phone:'617-555-0101',address:'100 Example Street, Braintree, MA 02184',position:'Home Health Aide',employmentType:'Part-time',startDate:'2027-01-02'};
 d.qualifications={education:'Example College - Certificate in Health Support, 2025',licenses:'CPR certification - Example training center',skills:'Care coordination and communication',equipment:'Mobility support equipment'};
 d.history={noPreviousEmployment:false,employers:[{employer:'Example Community Care',jobTitle:'Care assistant',responsibilities:'Supported daily routines and coordinated appointments.',from:'2024-05',to:'2026-01',current:false,supervisor:'Morgan Example',supervisorEmail:'morgan@example.net',supervisorPhone:'617-555-0102',reason:'Seeking a new care environment.'}],contactCurrent:'Not applicable'};
 d.availability={weeklyHours:24,slots:['Monday:Morning','Wednesday:Afternoon','Saturday:Overnight'],transportation:'Public transit and arranged rides where appropriate.',references:[{name:'Taylor Example',relationship:'Former colleague',company:'Example Community Care',email:'taylor@example.net',phone:'617-555-0103'}]};
 d.certified=true;d.privacyConsent=true;d.signatureAgreement=true;d.signature=d.personal.fullName;d.submittedAt='2026-11-27T12:00:00.000Z';return applicationSchema.parse(d);
}
