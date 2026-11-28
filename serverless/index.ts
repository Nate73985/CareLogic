import fontBytes from './assets/NotoSans-Regular.ttf';
import { handleApplication, type Env } from './worker';
export default {fetch(request:Request,env:Omit<Env,'PDF_FONT'>){return handleApplication(request,{...env,PDF_FONT:{arrayBuffer:async()=>fontBytes}});}};
