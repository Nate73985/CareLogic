import { CTA, Values } from '@/components/content';
import { Photo } from '@/components/ui';
import { media } from '@/config/media';
import { mission, commitment } from '@/config/site';
import { AccreditationFeature } from '@/components/accreditation';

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

    <AccreditationFeature/>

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
      <p className="lead">CareLogic Health Services, LLC is a licensed home care agency accredited by ACHC (Accreditation Commission for Health Care) located at 150 Grossman Drive, Suite 203, <a href="https://www.google.com/maps/search/150+Grossman+Drive,+suite+203+Braintree,+MA+02184?entry=gmail&source=g" target="_blank" rel="noopener noreferrer" className="underline">Braintree, MA 02184</a>. Our agency is run under the leadership of the president/CEO and the management team.</p>
      <h3>Who We Are</h3>
      <p>We are a Caring, compassionate group of patient advocates seeking to improve the lives of members of our community by offering person-centered care to our clients.</p>
      <p>CareLogic Health Services LLC is a strong advocate for members served, through collaborative efforts with members of the community and various stakeholders to resolve issues of mutual concern such as improvements to existing services and filling gaps in service to offer a full array of community supports.</p>
      <p>The agency’s advocacy includes providing support and accommodations for individuals with special needs, elderly individuals, Individuals with physical and intellectual disabilities or members who are marginalized due to racial inequity, cultural and linguistic diversity.</p>
      <p>CareLogic Health Services LLC works at several levels to advocate with, and on behalf of, persons, groups, and families served utilizing various methods such as allowing direct care staff the time to assist members served in solving issues related to the individual care.</p>
      <p>At CareLogic Health Services LLC, we continually strive to hire and retain qualified staff who are also committed to providing the utmost care. This is our watchword.</p>
    </section>
    <CTA/>
  </>;
}
