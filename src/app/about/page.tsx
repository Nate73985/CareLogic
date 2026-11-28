import { CTA, Values } from '@/components/content';
import { Photo } from '@/components/ui';
import { media } from '@/config/media';
import { mission, commitment } from '@/config/site';

export const metadata = {
  title: 'About Us',
  description: 'Learn about CareLogic Health Services LLC, our mission, core values, patient advocacy, and home health care team in Braintree, Massachusetts.',
  alternates: { canonical: '/about' },
};

export default function About() {
  return <>
    <section className="page-hero section">
      <p className="eyebrow">COMPASSION IN EVERY TOUCH</p>
      <h1>CareLogic Health Services LLC</h1>
    </section>

    <section className="section split">
      <Photo asset={media.about}/>
      <div>
        <p className="eyebrow">COMPASSION IN EVERY TOUCH</p>
        <h2>Mission Statement</h2>
        <p>{mission}</p>
        <p>{commitment}</p>
      </div>
    </section>

    <section className="section values-section">
      <h2>Our Core Values</h2>
      <Values/>
      <p className="eyebrow about-tagline">COMPASSION IN EVERY TOUCH</p>
    </section>

    <section className="section about-story">
      <h2>About CareLogic Health Services LLC</h2>
      <p className="lead">CareLogic Health Services LLC is a licensed Home Health Care Agency located at 150 Grossman Drive, Suite 203, Braintree Massachusetts 02184. Our agency is run under the leadership of the President/CEO and the Management Team.</p>
      <h3>Who We Are</h3>
      <p>We are a Caring, compassionate group of patient advocates seeking to improve the lives of members of our community by offering person-centered care to our clients.</p>
      <p>CareLogic Health Services LLC is a strong advocate for members served, through collaborative efforts with members of the community and various stakeholders to resolve issues of mutual concern such as improvements to existing services and filling gaps in service to offer a full array of community supports.</p>
      <p>The agency’s advocacy includes providing support and accommodations for individuals with special needs, elderly individuals, Individuals with physical and intellectual disabilities or members who are marginalized due to racial inequity, cultural and linguistic diversity.</p>
      <p>CareLogic Health Services LLC works at several levels to advocate with, and on behalf of, persons, groups, and families served utilizing various methods such as allowing direct care staff the time to assist members served in solving issues related to the individual care.</p>
      <p>The agency is a for-profit organization and is funded through reimbursements from Private Insurance, Private pay, Workers Compensation, Medicare and Medicaid for services rendered to Clients.</p>
      <p>Our hours of Operation are Monday through Friday from 10AM to 6PM except during Company Holidays.</p>
      <p>We have experience servicing elderly patients who are aging in their homes, surrounded by family and loved ones while ensuring they get the needed services; other Individuals who are limited in mobility due to injury or illness. Our team of Caregivers includes RN’s, LPN’s, CNA’s, HHA’s, PCA’s and are well trained and devoted to caring for our clients as this is the core of what we do.</p>
      <p>CareLogic Health Services LLC has been providing services to the community since May 2024 through our various programs ranging from Adult Foster Care (1 member) and Home Health/Medicare Accreditation (in process) where we have provided and coordinated care for over ten (10) patients in accordance with the Accrediting body's regulations (ACHC).</p>
      <p>Currently we have 3 Registered Nurses (RN’s), 4 Licensed Practical Nurses (LPN’s) and 10 HHA/PCA/HM on our team.</p>
      <p>At CareLogic Health Services LLC, we continually strive to hire and retain qualified staff who are also committed to providing the utmost care. This is our watchword.</p>
    </section>
    <CTA/>
  </>;
}
