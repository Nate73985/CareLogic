// The public application uses the separately deployed, email-only serverless endpoint.
export async function POST(){return Response.json({message:'Please use the employment application on the Careers page.'},{status:410})}
